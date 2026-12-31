/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { test } from 'node:test'
import assert from 'node:assert/strict'
import {
  canSignUpWithoutPassword,
  emailCanBeSkipped,
  emailSkipConfirmEnabled,
  minimumSignInMethods,
  primaryMethodCount,
  resolveRegistrationMethods,
} from '../../frontend/src/lib/registration.js'

test('注册方式：优先用服务端配置，缺省时兼容旧参数', () => {
  assert.deepEqual(
    resolveRegistrationMethods({ methods: { password: false, email: true, oauth: false } }, [], true),
    { password: false, email: true, oauth: false },
  )
  assert.deepEqual(resolveRegistrationMethods(undefined, [{ slug: 'github' }], true), { password: true, email: true, oauth: true })
  assert.deepEqual(resolveRegistrationMethods(undefined, [], false), { password: false, email: true, oauth: false })
})

test('注册方式：主登录方式只数密码 / 邮箱 / 第三方', () => {
  assert.equal(primaryMethodCount({}), 0)
  assert.equal(primaryMethodCount({ password: true }), 1)
  assert.equal(primaryMethodCount({ password: true, totp: true, recovery_code: true }), 1)
  assert.equal(primaryMethodCount({ email: true, oauth: true }), 2)
})

test('不设密码：至少一种主方式，且站点下限不高于 1 才允许', () => {
  assert.equal(canSignUpWithoutPassword({ email: true }, 1), true)
  assert.equal(canSignUpWithoutPassword({ email: true }, 2), false)
  assert.equal(canSignUpWithoutPassword({ email: false }, 1), false)
  assert.equal(canSignUpWithoutPassword({ password: true }, 1), false)
  assert.equal(minimumSignInMethods(0), 1)
  assert.equal(minimumSignInMethods('2'), 2)
})

test('邮箱可跳过：只有站点不强制、不是未成年、也不靠邮箱顶密码时才允许', () => {
  assert.equal(emailCanBeSkipped({ emailRequired: false }), true)
  assert.equal(emailCanBeSkipped({ emailRequired: true }), false)
  assert.equal(emailCanBeSkipped(undefined), false)
  assert.equal(emailCanBeSkipped({ emailRequired: false }, { isChild: true }), false)
  assert.equal(emailCanBeSkipped({ emailRequired: false }, { noPassword: true }), false)
})

test('邮箱跳过确认：默认要确认，站点显式关掉才不确认', () => {
  assert.equal(emailSkipConfirmEnabled(undefined), true)
  assert.equal(emailSkipConfirmEnabled({ emailRequired: false }), true)
  assert.equal(emailSkipConfirmEnabled({ emailRequired: false, emailSkipConfirm: true }), true)
  assert.equal(emailSkipConfirmEnabled({ emailRequired: false, emailSkipConfirm: false }), false)
})
