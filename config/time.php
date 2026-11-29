<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/**
 * 时间与时区。
 *
 * 数据库一律存 UTC；这里只决定「给人看的时候用哪个时区」。
 * config/ 是站点私有目录，升级和自动更新不会覆盖这个文件。
 *
 * 时区可以写 IANA 名（推荐，PHP 自带完整时区表和夏令时规则），
 * 也可以写固定偏移（如 '+08:00'）。留空 / null 就是 UTC。
 */
return [
    // 站点时区：没登录的人、CLI、定时任务、维护窗口都按它算。
    'timezone' => getenv('NOMEN_TIME_ZONE') === false || getenv('NOMEN_TIME_ZONE') === '' ? 'UTC' : getenv('NOMEN_TIME_ZONE'),

    // 允许每个用户在「设置 → 偏好」里选自己的时区；false = 全站统一用站点时区。
    'user_timezone' => getenv('NOMEN_TIME_USER_ZONE') === false || getenv('NOMEN_TIME_USER_ZONE') === '' ? '1' : getenv('NOMEN_TIME_USER_ZONE'),

    /*
     * 升级时把旧数据按这个时区一次性转成 UTC。
     *
     * 老版本存的是服务器本地墙钟；新版本统一存 UTC。升级前把这里设成
     * 旧数据实际用的时区（通常和站点时区一致），bin/nomen upgrade 会自动
     * 备份数据库、转换所有 datetime 列，并在 app_meta 记一个标记，只跑一次。
     *
     * null = 先用上面的 timezone；它还是默认 UTC 时，用 PHP 启动前的默认时区兜底。
     * MySQL 的服务器时区如果和 PHP 不一致，这里要显式写旧数据实际用的时区。
     * 新装站不用管（安装器会直接标记成已转换）。
     */
    'legacy_timezone' => getenv('NOMEN_TIME_LEGACY_ZONE') ?: null,

    /*
     * 自定义规则：需要按历史日期 / 特殊夏令时 / 自定义逻辑决定时区时用。
     *
     * 返回 DateTimeZone，或者时区名 / 偏移字符串。每次取站点时区都会调用，
     * 参数是当前的 UTC 时刻。返回 null / 非法值时回退到上面的 timezone。
     *
     * 例：
     * 'resolver' => static function (DateTimeImmutable $utc): DateTimeZone {
     *     // 某段历史时期用 +07:00，其余用 +08:00
     *     return new DateTimeZone($utc < new DateTimeImmutable('1990-01-01') ? '+07:00' : '+08:00');
     * },
     */
    'resolver' => null,
];
