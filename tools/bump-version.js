#!/usr/bin/env node
/**
 * Increment ERP version (BCL_ERP_Vx.y.z) in frontend + API constants.
 *
 * Scheme (same as .githooks/pre-commit):
 *   raise the patch on every bump (3.9.20 → 3.9.21).
 *   minor and major change only when VERSION is edited by hand.
 *
 * laravel-app/VERSION is the single source of truth when present.
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');

const VERSION_FILES = [
  path.join(ROOT, 'src/constants/appVersion.js'),
  path.join(ROOT, 'apps/api/src/constants/appVersion.js'),
];

const VERSION_RE = /(?:BCL_ERP_V\.?|ABT_ERP_V\.)(\d+)\.(\d+)\.(\d+)/;

function readVersion(filePath) {
  const content = fs.readFileSync(filePath, 'utf8');
  const match = content.match(/export const APP_VERSION = '((?:BCL_ERP_V\.?|ABT_ERP_V\.)\d+\.\d+\.\d+)';/);
  if (!match) throw new Error(`Could not read APP_VERSION from ${filePath}`);
  return match[1];
}

function bumpVersionString(version) {
  const match = version.match(VERSION_RE);
  if (!match) throw new Error(`Invalid version format: ${version}`);
  const major = Number(match[1]);
  const minor = Number(match[2]);
  const patch = Number(match[3]) + 1;
  return `BCL_ERP_V${major}.${minor}.${patch}`;
}

function replaceVersionInFile(filePath, nextVersion) {
  let content = fs.readFileSync(filePath, 'utf8');
  content = content.replace(
    /export const APP_VERSION = '(?:BCL_ERP_V\.?|ABT_ERP_V\.)\d+\.\d+\.\d+';/,
    `export const APP_VERSION = '${nextVersion}';`
  );
  fs.writeFileSync(filePath, content);
}

function readLaravelVersion() {
  const file = path.join(ROOT, 'laravel-app/VERSION');
  if (!fs.existsSync(file)) return null;
  const raw = fs.readFileSync(file, 'utf8').trim();
  return /^\d+\.\d+\.\d+$/.test(raw) ? `BCL_ERP_V${raw}` : null;
}

function writeLaravelVersion(nextVersion) {
  const file = path.join(ROOT, 'laravel-app/VERSION');
  const semver = nextVersion.replace(/^BCL_ERP_V/, '');
  fs.writeFileSync(file, `${semver}\n`);
}

function main() {
  const current = readLaravelVersion() || readVersion(VERSION_FILES[0]);
  const next = bumpVersionString(current);
  writeLaravelVersion(next);

  for (const filePath of VERSION_FILES) {
    replaceVersionInFile(filePath, next);
  }

  console.log(`${current} -> ${next}`);
  return next;
}

main();
