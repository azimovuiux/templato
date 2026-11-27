/** Big uppercase page title. Each letter is its own span so it can rise in on load. */
export function Title({ lines, sup, id = 'h1' }: { lines: string[]; sup?: string; id?: string }) {
  let i = 0
  return (
    <h1 id={id}>
      {lines.map((line, li) => (
        <span className="ln" key={li}>
          {[...line].map((c, ci) => (
            <span className="ch" key={ci} style={{ ['--i' as string]: i++ }}>
              {c === ' ' ? ' ' : c}
            </span>
          ))}
          {sup && li === lines.length - 1 && (
            <sup className="ch" style={{ ['--i' as string]: i + 6 }}>{sup}</sup>
          )}
        </span>
      ))}
    </h1>
  )
}
