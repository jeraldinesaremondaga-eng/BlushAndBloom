import { Database } from "bun:sqlite";
import { cpSync, existsSync, mkdirSync, unlinkSync } from "node:fs";
import { resolve } from "node:path";
import { City, Country, State } from "country-state-city";
import { Metadata, isSupportedCountry, type CountryCode } from "libphonenumber-js/max";
import metadataJson from "libphonenumber-js/metadata.max.json";
import { POSTCODE_REGEXES } from "postcode-validator/lib/esm/postcode-regexes.js";

const outPath = resolve(import.meta.dir, "../database/locations.sqlite");
if (existsSync(outPath)) {
  unlinkSync(outPath);
}

// Copy crisp 4x3 SVG country flags into public/images/flags
const flagsSrc = resolve(import.meta.dir, "../node_modules/flag-icons/flags/4x3");
const flagsDest = resolve(import.meta.dir, "../public/images/flags");
if (existsSync(flagsSrc)) {
  mkdirSync(flagsDest, { recursive: true });
  cpSync(flagsSrc, flagsDest, { recursive: true });
}

const phoneMeta = new Metadata(metadataJson as never);

function getPhoneCaps(iso: string): { maxDigits: number; trunkPrefix: string } {
  if (!isSupportedCountry(iso as CountryCode)) {
    return { maxDigits: 15, trunkPrefix: "" };
  }
  phoneMeta.selectNumberingPlan(iso as CountryCode);
  const mobile = phoneMeta.type("MOBILE")?.possibleLengths() ?? [];
  const fixed = phoneMeta.type("FIXED_LINE")?.possibleLengths() ?? [];
  const combined = [...mobile, ...fixed];
  const fallback = phoneMeta.possibleLengths() ?? [15];
  const maxDigits = combined.length > 0 ? Math.max(...combined) : Math.max(...fallback);
  const trunkPrefix = phoneMeta.numberingPlan?.nationalPrefix() ?? "";
  return { maxDigits, trunkPrefix };
}

const db = new Database(outPath);
db.exec(`
  PRAGMA journal_mode = OFF;
  PRAGMA synchronous = OFF;
  CREATE TABLE countries (
    iso TEXT PRIMARY KEY,
    name TEXT NOT NULL,
    name_lower TEXT NOT NULL,
    flag TEXT NOT NULL,
    phonecode TEXT NOT NULL,
    max_phone_digits INTEGER NOT NULL DEFAULT 15,
    trunk_prefix TEXT NOT NULL DEFAULT '',
    postcode_regex TEXT,
    postcode_flags TEXT
  );
  CREATE INDEX idx_countries_name_lower ON countries(name_lower);
  CREATE TABLE cities (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    country_iso TEXT NOT NULL,
    name TEXT NOT NULL,
    name_lower TEXT NOT NULL
  );
  CREATE INDEX idx_cities_country_lower ON cities(country_iso, name_lower);
`);

const insertCountry = db.prepare(
  "INSERT INTO countries (iso, name, name_lower, flag, phonecode, max_phone_digits, trunk_prefix, postcode_regex, postcode_flags) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
);
const insertCity = db.prepare(
  "INSERT INTO cities (country_iso, name, name_lower) VALUES (?, ?, ?)"
);

const allCountries = Country.getAllCountries();

const tx = db.transaction(() => {
  let totalCities = 0;

  for (const c of allCountries) {
    const regex = POSTCODE_REGEXES.get(c.isoCode as never);
    const dial = String(c.phonecode ?? "").replace(/^\+/, "").trim();
    const { maxDigits, trunkPrefix } = getPhoneCaps(c.isoCode);

    insertCountry.run(
      c.isoCode,
      c.name,
      c.name.toLowerCase(),
      c.flag ?? "",
      dial,
      maxDigits,
      trunkPrefix,
      regex ? regex.source : null,
      regex ? regex.flags : null
    );

    const rawCities = City.getCitiesOfCountry(c.isoCode) ?? [];
    const unique = new Map<string, string>();
    for (const city of rawCities) {
      const trimmed = city.name.trim();
      if (!trimmed) continue;
      const key = trimmed.toLowerCase();
      if (!unique.has(key)) {
        unique.set(key, trimmed);
      }
    }

    if (unique.size === 0) {
      const states = State.getStatesOfCountry(c.isoCode);
      for (const s of states) {
        const trimmed = s.name.trim();
        if (trimmed && !unique.has(trimmed.toLowerCase())) {
          unique.set(trimmed.toLowerCase(), trimmed);
        }
      }
      if (!unique.has(c.name.toLowerCase())) {
        unique.set(c.name.toLowerCase(), c.name);
      }
    } else if (c.isoCode === "SG" && !unique.has("singapore")) {
      unique.set("singapore", "Singapore");
    }

    const sorted = Array.from(unique.values()).sort((a, b) => a.localeCompare(b));
    for (const name of sorted) {
      insertCity.run(c.isoCode, name, name.toLowerCase());
      totalCities++;
    }
  }

  console.log(`Built ${outPath}: ${allCountries.length} countries, ${totalCities} unique cities + SVG flags copied.`);
});

tx();
db.exec("VACUUM;");
db.close();
