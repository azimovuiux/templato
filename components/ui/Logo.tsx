export const T_PATH =
  'M41.1568 33C42.0114 33 42.8254 33.3645 43.3946 34.002L52.3193 43.998C52.8884 44.6355 53.7025 45 54.5571 45H65.4429C66.2975 45 67.1116 44.6355 67.6807 43.998L76.6054 34.002C77.1746 33.3645 77.9886 33 78.8432 33L97 33C98.6569 33 100 34.3431 100 36V44C100 45.6569 98.6569 47 97 47H70C68.3431 47 67 48.3431 67 50V95C67 96.6569 65.6569 98 64 98H56C54.3431 98 53 96.6569 53 95V50C53 48.3431 51.6569 47 50 47H23C21.3431 47 20 45.6569 20 44V36C20 34.3431 21.3431 33 23 33L41.1568 33Z'

/** The Templato badge: rounded square with the T. Colours come from --lb (badge) and --lt (letter). */
export function LogoBadge({ className }: { className?: string }) {
  return (
    <svg viewBox="0 0 121 121" className={className} aria-hidden="true">
      <rect width="121" height="121" rx="29" style={{ fill: 'var(--lb,#fff)' }} />
      <path d={T_PATH} style={{ fill: 'var(--lt,#000)' }} />
    </svg>
  )
}

/** The T on its own, in the current fill colour */
export function LogoMark({ className }: { className?: string }) {
  return (
    <svg viewBox="18 31 84 69" className={className} aria-hidden="true">
      <path d={T_PATH} />
    </svg>
  )
}
