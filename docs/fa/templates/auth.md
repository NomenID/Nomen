# قالب: صفحه‌های ورود و ثبت‌نام

> این صفحه توسط `code-scripts/docgen.php` تولید می‌شود؛ پس از تغییر کد کافی است دوباره تولیدش کنید؛ ویرایش دستی روی آن بازنویسی می‌شود.
>
> منبع: نقاط فراخوانی `Response::view()` در کد و `docs-internal/docmeta/templates.json`

### login

صفحه ورود. پنج روش در یک صفحه جابه‌جا می‌شوند: رمز عبور، کد تأیید ایمیلی، کلید موقت، احراز هویت زیست‌سنجی و ورود از طریق شخص ثالث؛ اینکه کدام‌ها نمایش داده شوند را کلید «روش ورود» مدیر تعیین می‌کند.

- فایل: `templates/login.php`
- متغیرها: `error`، `success`، `redirect_to`، `requireCaptcha`، `failedMethods`، `methods`
- توجه: جزیره `LoginApp` سوار می‌شود و کل صفحه را در دست می‌گیرد؛ بدون JavaScript فقط پیام انگلیسی نمایش داده می‌شود و فرم ورود HTML خالص ارائه نمی‌شود.

### register

صفحه ثبت‌نام. وقتی ثبت‌نام با رمز عبور غیرفعال است، فقط دکمه ورود از طریق شخص ثالث می‌ماند؛ این تصمیم در ویژگی `passwordRegistration` متعلق به `RegisterApp` است.

- فایل: `templates/register.php`
- متغیرها: `error`، `old`، `detectedCountry`، `passwordRegistration`، `requireCaptcha`، `redirect_to`

### register-verify

صفحه پیام «به ایمیلت برو و روی لینک فعال‌سازی بزن» پس از تکمیل ثبت‌نام.

- فایل: `templates/register-verify.php`
- متغیرها: `email`، `maskedEmail`، `isMinor`، `error`، `success`، `resendAfter`، `redirect_to`

### activate

صفحه مقصد لینک فعال‌سازی. هر سه نتیجه — موفق، ناموفق یا از قبل فعال‌شده — از همین صفحه استفاده می‌کنند و با متغیرها از هم جدا می‌شوند.

- فایل: `templates/activate.php`
- متغیرها: `error`، `success`، `email`، `is_minor`، `uses_guardian_address`، `redirect_to`

### 2fa-verify

صفحه ورودی تأیید دو مرحله‌ای. پس از گذراندن بررسی ورود این‌جا می‌ایستد؛ تنها با وارد کردن TOTP یا کد بازیابی درست، جلسه واقعاً ساخته می‌شود.

- فایل: `templates/2fa-verify.php`
- متغیرها: `pending`، `factors`، `firstFactor`، `emailChoices`، `error`

### authorize

صفحه تأیید مجوز OAuth. نام برنامه، scopeهای درخواستی و حسابِ در حال ورود را فهرست می‌کند؛ با `prompt=none` یا اگر مجوز قبلاً داده شده باشد، این صفحه رندر نمی‌شود.

- فایل: `templates/authorize.php`
- متغیرها: `client`، `scope`، `state`، `user`، `scopeDescriptions`، `scopeRisks`، `requestedScopeList`، `redirectUri`، `clientId`، `responseType`، `isFirstParty`، `quickLogin`، `quickSettingsUrl`
- توجه: بدون JavaScript فقط پیام انگلیسی نمایش داده می‌شود و فرم مجوز رندر نمی‌شود.

### fast-pass

صفحه کلید موقت (گذرنامه سریع). برای موقعیت‌هایی که تایپ رمز عبور ناخوشایند است، اعتبارنامه یک‌بارمصرف می‌سازد.

- فایل: `templates/fast-pass.php`
- متغیرها: `error`، `success`، `redirect_to`
- توجه: جزیره `FastPassApp` سوار می‌شود؛ بدون JavaScript فقط پیام انگلیسی نمایش داده می‌شود و فرم HTML خالص ارائه نمی‌شود.
