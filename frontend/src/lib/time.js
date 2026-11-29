/**
 * 后台里的 epoch 时间统一按管理员在设置里选的时区显示。
 * 服务端在 admin shell 的 viewer.timeZone 里给 {name, offsetMinutes}。
 */
export function formatTimestamp(ts, timeZone) {
  const value = Number(ts)
  if (!value) return ''

  const date = new Date(value * 1000)
  const name = timeZone && timeZone.name

  if (name) {
    try {
      return new Intl.DateTimeFormat(undefined, { timeZone: name }).format(date)
    } catch {
      // 固定偏移（如 +08:00）不是所有浏览器都认，退回手工偏移
    }
  }

  const offset = Number(timeZone?.offsetMinutes || 0)
  if (offset) {
    return new Date((value + offset * 60) * 1000)
      .toLocaleString(undefined, { timeZone: 'UTC' })
  }

  return date.toLocaleString()
}
