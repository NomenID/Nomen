<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

/**
 * 账号状态 / 申诉流程被安全决策钩子拦下时抛出，消息可以直接展示给当前操作者。
 */
final class AccountBlocked extends \RuntimeException
{
}
