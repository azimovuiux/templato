/**
 * Startup file for cPanel "Setup Node.js App" (Phusion Passenger) and other plain Node hosts.
 * Run `npm ci && npm run build` first; this file serves the production build.
 * cPanel passes the port in PORT; locally it falls back to 3000.
 */
const { createServer } = require('node:http')
const next = require('next')

const port = Number(process.env.PORT) || 3000
const app = next({ dev: false, dir: __dirname })
const handle = app.getRequestHandler()

app.prepare().then(() => {
  createServer((req, res) => handle(req, res)).listen(port, () => {
    console.log(`Templato is running on port ${port}`)
  })
})
