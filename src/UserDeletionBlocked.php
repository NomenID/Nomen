<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

/** 插件通过 user.delete.pre 拦下删号时抛出；调用方转成自己的失败响应。 */
final class UserDeletionBlocked extends \RuntimeException
{
}
