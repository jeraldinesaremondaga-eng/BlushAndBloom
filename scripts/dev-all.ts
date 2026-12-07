/**
 * Starts the shop: checks everything, rebuilds the site files when they change,
 * runs the PHP server, and opens your browser.  Run with:  bun run start
 */
import { createServer } from "node:net";
import { reportFailure, root, runDoctor } from "./doctor";

async function findFreePort(start: number): Promise<number> {
  for (let port = start; port < start + 20; port++) {
    const free = await new Promise<boolean>((done) => {
      const server = createServer();
      server.once("error", () => done(false));
      server.once("listening", () => server.close(() => done(true)));
      server.listen(port, "127.0.0.1");
    });
    if (free) return port;
  }
  throw new Error("Couldn't find a free port. Close other programs and try again.");
}

function openBrowser(target: string) {
  const cmd =
    process.platform === "win32" ? ["cmd", "/c", "start", "", target]
    : process.platform === "darwin" ? ["open", target]
    : ["xdg-open", target];
  try {
    Bun.spawn(cmd, { stdout: "ignore", stderr: "ignore" });
  } catch {
    console.log(`Open this address in your browser: ${target}`);
  }
}

async function waitForServer(url: string): Promise<boolean> {
  for (let i = 0; i < 50; i++) {
    try {
      await fetch(url);
      return true;
    } catch {
      await Bun.sleep(200);
    }
  }
  return false;
}

try {
  const { adminPassword } = await runDoctor();
  const port = await findFreePort(8000);
  const url = `http://localhost:${port}`;

  const procs = [
    Bun.spawn(["bun", "run", "dev"], { cwd: root, stdout: "ignore", stderr: "inherit" }),
    Bun.spawn(["php", "-S", `localhost:${port}`, "-t", "public", "public/router.php"], { cwd: root, stdout: "ignore", stderr: "ignore" }),
  ];

  let stopping = false;
  const stop = () => {
    if (stopping) return;
    stopping = true;
    for (const p of procs) p.kill();
    process.exit(0);
  };
  process.on("SIGINT", stop);
  process.on("SIGTERM", stop);
  for (const p of procs) void p.exited.then(stop);

  if (await waitForServer(url)) {
    console.log("==============================================");
    console.log("  Blush and Bloom is running");
    console.log(`  Shop:   ${url}`);
    console.log(`  Admin:  ${url}/admin   (any username, password: ${adminPassword})`);
    console.log("");
    console.log("  Keep this window open while you use the shop.");
    console.log("  Close it, or press Ctrl+C, to stop.");
    console.log("==============================================");
    openBrowser(url);
  } else {
    console.error("The shop didn't start. Close this window and open it again.");
    stop();
  }
} catch (error) {
  reportFailure(error);
}
