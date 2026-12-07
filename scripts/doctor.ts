/**
 * Checks everything the shop needs and fixes what it can:
 *  - PHP is installed, is new enough, and has a php.ini with the SQLite and mbstring extensions turned on
 *  - website packages are installed and the site files are built
 *  - the storage folder can be written to
 *  - a .env file with an admin password exists
 *
 * Run it with:  bun run fix
 * It also runs automatically at the start of:  bun run start
 */
import { accessSync, constants, copyFileSync, existsSync, mkdirSync, readdirSync, readFileSync, statSync, writeFileSync } from "node:fs";
import { randomBytes } from "node:crypto";
import { dirname, join, resolve } from "node:path";

export const root = resolve(import.meta.dir, "..");
const REQUIRED_EXTENSIONS = ["pdo_sqlite", "sqlite3", "mbstring"];

const say = (msg: string) => console.log(msg);
const ok = (msg: string) => console.log(`  [ok]     ${msg}`);
const fixed = (msg: string) => console.log(`  [fixed]  ${msg}`);

export class FriendlyError extends Error {}

function run(cmd: string[], cwd = root): { code: number; out: string } {
  try {
    const p = Bun.spawnSync(cmd, { cwd, stdout: "pipe", stderr: "pipe" });
    return { code: p.exitCode ?? 1, out: (p.stdout.toString() + p.stderr.toString()).trim() };
  } catch {
    return { code: 127, out: "" };
  }
}

const phpEval = (code: string) => run(["php", "-r", code]).out;

/** Returns the required extensions PHP is missing. */
function checkPhp(): string[] {
  const version = run(["php", "-r", "echo PHP_VERSION;"]);
  if (version.code !== 0) {
    throw new FriendlyError(
      "PHP is not installed, or this window doesn't know where it is.\n" +
        'Close this window and double-click "Start Blush and Bloom.bat" again. It installs PHP for you.',
    );
  }
  const [major, minor] = version.out.split(".").map(Number);
  if (major < 8 || (major === 8 && minor < 1)) {
    throw new FriendlyError(
      `PHP ${version.out} is too old. The shop needs PHP 8.1 or newer.\n` + 'Double-click "Start Blush and Bloom.bat" to install a newer one.',
    );
  }
  ok(`PHP ${version.out} is installed`);
  const loaded = phpEval("echo implode(',', array_map('strtolower', get_loaded_extensions()));").split(",");
  return REQUIRED_EXTENSIONS.filter((ext) => !loaded.includes(ext));
}

/** Turns ";extension=pdo_sqlite" into "extension=pdo_sqlite", or adds the line if it isn't there at all. */
function enableExtension(ini: string, name: string): string {
  const body = `"?(php_)?${name}(\\.dll|\\.so)?"?`;
  if (new RegExp(`^\\s*extension\\s*=\\s*${body}\\s*$`, "mi").test(ini)) return ini;
  const commented = new RegExp(`^\\s*;\\s*extension\\s*=\\s*${body}\\s*$`, "mi");
  if (commented.test(ini)) return ini.replace(commented, `extension=${name}`);
  return ini.replace(/\s*$/, "") + `\nextension=${name}\n`;
}

function fixPhpIni(missing: string[]): void {
  const phpDir = dirname(phpEval("echo PHP_BINARY;"));
  let iniPath = phpEval("echo php_ini_loaded_file() ?: '';");

  if (!iniPath) {
    // A fresh PHP install has no php.ini at all. Make one from the template that ships with PHP.
    const template = ["php.ini-development", "php.ini-production"].map((f) => join(phpDir, f)).find(existsSync);
    if (!template) {
      throw new FriendlyError(
        `PHP has no php.ini and I couldn't find a template to copy.\nLooked in: ${phpDir}\nPlease send a photo of this message to whoever gave you the shop.`,
      );
    }
    iniPath = join(phpDir, "php.ini");
    copyFileSync(template, iniPath);
    fixed(`created ${iniPath}`);
  }

  const original = readFileSync(iniPath, "utf8");
  let ini = original;

  if (process.platform === "win32" && !/^\s*extension_dir\s*=/m.test(ini)) {
    const commented = /^\s*;\s*extension_dir\s*=\s*"ext"\s*$/m;
    ini = commented.test(ini) ? ini.replace(commented, 'extension_dir = "ext"') : ini + '\nextension_dir = "ext"\n';
  }
  for (const name of missing) ini = enableExtension(ini, name);

  if (ini !== original) {
    writeFileSync(iniPath, ini);
    fixed(`turned on ${missing.join(", ")} in ${iniPath}`);
  }

  const stillMissing = checkPhp();
  if (stillMissing.length > 0) {
    throw new FriendlyError(
      `PHP still can't load: ${stillMissing.join(", ")}.\n` +
        `The extension files should be in the "ext" folder next to php.exe (${join(phpDir, "ext")}).\n` +
        "Please send a photo of this message to whoever gave you the shop.",
    );
  }
}

function newestMtime(path: string): number {
  if (!existsSync(path)) return 0;
  const stat = statSync(path);
  if (!stat.isDirectory()) return stat.mtimeMs;
  return Math.max(0, ...readdirSync(path).map((name) => newestMtime(join(path, name))));
}

function checkPackagesAndBuild(): void {
  if (
    !existsSync(join(root, "node_modules", "gsap")) ||
    !existsSync(join(root, "node_modules", "libphonenumber-js")) ||
    !existsSync(join(root, "node_modules", "flag-icons"))
  ) {
    say("  Installing website packages (needs internet, takes a minute)...");
    const result = run(["bun", "install"]);
    if (result.code !== 0) {
      throw new FriendlyError(`Installing the website packages failed. Check your internet connection and try again.\n\n${result.out}`);
    }
    fixed("website packages installed");
  } else {
    ok("website packages are installed");
  }

  const locationsDb = join(root, "database", "locations.sqlite");
  const flagsDir = join(root, "public", "images", "flags");
  if (!existsSync(locationsDb) || !existsSync(flagsDir)) {
    say("  Building locations database and flags...");
    const result = run(["bun", "run", "locations"]);
    if (result.code !== 0) throw new FriendlyError(`Building the locations database failed.\n\n${result.out}`);
    fixed("locations database and flags built");
  } else {
    ok("locations database is ready");
  }

  const built = join(root, "public", "assets", "main.js");
  const newestSource = Math.max(...["src/ts", "src/css", "package.json"].map((p) => newestMtime(join(root, p))));
  if (!existsSync(built) || statSync(built).mtimeMs < newestSource) {
    say("  Building the website files...");
    const result = run(["bun", "run", "build"]);
    if (result.code !== 0) throw new FriendlyError(`Building the website files failed.\n\n${result.out}`);
    fixed("website files built");
  } else {
    ok("website files are up to date");
  }
}

function checkStorage(): void {
  const dir = join(root, "storage");
  try {
    mkdirSync(dir, { recursive: true });
    accessSync(dir, constants.W_OK);
    ok("orders can be saved");
  } catch {
    throw new FriendlyError(
      `The shop can't save orders because it isn't allowed to write to:\n${dir}\nMove the whole shop folder into your Documents folder and try again.`,
    );
  }
}

export function ensureEnv(): { adminPassword: string; created: boolean } {
  const file = join(root, ".env");
  let text = existsSync(file) ? readFileSync(file, "utf8") : "";
  const match = text.match(/^\s*ADMIN_PASSWORD\s*=\s*(.+?)\s*$/m);
  if (match) return { adminPassword: match[1].replace(/^["']|["']$/g, ""), created: false };
  const password = randomBytes(6).toString("hex");
  text += `${text && !text.endsWith("\n") ? "\n" : ""}# Password for the shop admin page (/admin). Change it any time, then restart the shop.\nADMIN_PASSWORD=${password}\n`;
  writeFileSync(file, text);
  return { adminPassword: password, created: true };
}

export async function runDoctor(): Promise<{ adminPassword: string }> {
  say("\nChecking that everything is ready...\n");
  const missing = checkPhp();
  if (missing.length > 0) {
    say(`  PHP is missing: ${missing.join(", ")}. Fixing that now...`);
    fixPhpIni(missing);
  } else {
    ok("PHP has everything the shop needs");
  }
  checkPackagesAndBuild();
  checkStorage();
  const env = ensureEnv();
  if (env.created) fixed("created your admin password");
  else ok("admin password is set");
  say("\nAll good.\n");
  return { adminPassword: env.adminPassword };
}

export function reportFailure(error: unknown): never {
  console.error("\n----------------------------------------------");
  console.error("Something needs attention:\n");
  console.error(error instanceof FriendlyError ? error.message : `Unexpected problem: ${(error as Error)?.message ?? error}`);
  console.error("----------------------------------------------\n");
  process.exit(1);
}

if (import.meta.main) {
  runDoctor().catch(reportFailure);
}
