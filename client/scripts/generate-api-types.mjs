import { writeFileSync } from "node:fs";
import { resolve, dirname } from "node:path";
import { fileURLToPath } from "node:url";

const __dirname = dirname(fileURLToPath(import.meta.url));
const apiUrl =
  process.env.OPENAPI_URL ?? "http://127.0.0.1:8000/docs/api.json";

const outPath = resolve(__dirname, "../src/types/api.generated.ts");

const header = `/* eslint-disable */
/** Auto-generated from OpenAPI. Run: pnpm generate:api-types */
`;

try {
  const res = await fetch(apiUrl);
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  const spec = await res.json();
  writeFileSync(
    outPath,
    `${header}export const openApiSpec = ${JSON.stringify(spec, null, 2)} as const;\n`,
  );
  console.log(`Wrote ${outPath}`);
} catch (err) {
  writeFileSync(
    outPath,
    `${header}// OpenAPI fetch failed (${err.message}). Using hand-written types in api.ts.\nexport {};\n`,
  );
  console.warn(`Fallback types file: ${err.message}`);
}
