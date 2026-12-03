/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

// 后台建号 / 重置密码用的随机密码。和服务端 Password::generate() 一样避开易混字符。
const ALPHABET = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789'

export function generatePassword(length = 16) {
  const size = Math.max(8, length)
  const buffer = new Uint32Array(1)
  const pick = () => {
    crypto.getRandomValues(buffer)
    return ALPHABET[buffer[0] % ALPHABET.length]
  }

  let out = ''
  do {
    out = ''
    for (let i = 0; i < size; i += 1) out += pick()
  } while (!/[A-Za-z]/.test(out) || !/\d/.test(out))

  return out
}
