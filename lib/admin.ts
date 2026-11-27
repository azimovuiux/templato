/**
 * When the admin panel (/keystatic) is available:
 * - always in development (`npm run dev`), saving to local files (or to GitHub while setting it up);
 * - in production only with GitHub storage (NEXT_PUBLIC_KEYSTATIC_STORAGE=github) and its GitHub App
 *   keys set, so editors must log in with a GitHub account that can write to the repository.
 * A production build with local storage would let anyone edit files without logging in, so it stays off.
 * If GitHub mode is on but its keys are missing, the site still builds and the admin stays off.
 */
const dev = process.env.NODE_ENV !== 'production'
const github = process.env.NEXT_PUBLIC_KEYSTATIC_STORAGE === 'github'
const githubKeys = Boolean(
  process.env.KEYSTATIC_GITHUB_CLIENT_ID && process.env.KEYSTATIC_GITHUB_CLIENT_SECRET && process.env.KEYSTATIC_SECRET,
)

export const adminEnabled = dev || (github && githubKeys)
