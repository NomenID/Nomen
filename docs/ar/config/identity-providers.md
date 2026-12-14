# config/identity-providers.php

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد إنشاءها بعد تعديل الكود، فالتعديلات اليدوية ستُستبدل.
>
> المصدر: `config/identity-providers.php`

إعدادات مسبقة لتسجيل الدخول عبر مزوّدين خارجيين. يمكن تجاوز كل حقل في لوحة الإدارة من قسم «طرق تسجيل الدخول»؛ هذا الجدول يحمل فقط القيم الأولية عند إنشاء مزوّد جديد، وتطابق أسماء الحقول مفاتيح JSON التي يعيدها userinfo لكل مزوّد.

56 عنصرًا إجمالًا.

## github

| المفتاح | متغير البيئة | القيمة الافتراضية | الوصف |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | عنوان أيقونة الزر؛ إذا تُرك فارغًا، يُستخدم الحرف الأول |
| `github.name` | — | GitHub | الاسم المعروض |
| `github.type` | — | oauth2 | نوع البروتوكول؛ حاليًا `oauth2` فقط |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | عنوان صفحة التخويل؛ المكان الذي يُوجَّه إليه المتصفح |
| `github.token_url` | — | https://github.com/login/oauth/access_token | عنوان استبدال token |
| `github.userinfo_url` | — | https://api.github.com/user | عنوان جلب بيانات المستخدم |
| `github.emails_url` | — | https://api.github.com/user/emails | عنوان جلب قائمة البريد الإلكتروني؛ إذا تُرك فارغًا لا يُستعلم عنه |
| `github.scopes` | — | read:user user:email | نطاقات scope المطلوبة، مفصولة بمسافات |
| `github.subject_field` | — | id | الحقل في بيانات المستخدم الذي يُستخدم كمعرّف فريد |
| `github.email_field` | — | email | حقل البريد الإلكتروني |
| `github.name_field` | — | name | حقل الاسم المعروض |
| `github.avatar_field` | — | avatar_url | حقل الصورة الرمزية |
| `github.email_verified_field` | — | '' | حقل «هل البريد الإلكتروني مُتحقَّق منه»؛ إذا تُرك فارغًا، يُثق بالبريد الذي يعيده المزوّد |
| `github.token_auth` | — | post | مكان وضع بيانات الاعتماد عند استبدال token: `post` في النموذج، و`basic` في ترويسة Authorization |

## google

| المفتاح | متغير البيئة | القيمة الافتراضية | الوصف |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | عنوان أيقونة الزر؛ إذا تُرك فارغًا، يُستخدم الحرف الأول |
| `google.name` | — | Google | الاسم المعروض |
| `google.type` | — | oidc | نوع البروتوكول؛ حاليًا `oauth2` فقط |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | عنوان صفحة التخويل؛ المكان الذي يُوجَّه إليه المتصفح |
| `google.token_url` | — | https://oauth2.googleapis.com/token | عنوان استبدال token |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | عنوان جلب بيانات المستخدم |
| `google.emails_url` | — | '' | عنوان جلب قائمة البريد الإلكتروني؛ إذا تُرك فارغًا لا يُستعلم عنه |
| `google.scopes` | — | openid profile email | نطاقات scope المطلوبة، مفصولة بمسافات |
| `google.subject_field` | — | sub | الحقل في بيانات المستخدم الذي يُستخدم كمعرّف فريد |
| `google.email_field` | — | email | حقل البريد الإلكتروني |
| `google.name_field` | — | name | حقل الاسم المعروض |
| `google.avatar_field` | — | picture | حقل الصورة الرمزية |
| `google.email_verified_field` | — | email_verified | حقل «هل البريد الإلكتروني مُتحقَّق منه»؛ إذا تُرك فارغًا، يُثق بالبريد الذي يعيده المزوّد |
| `google.token_auth` | — | post | مكان وضع بيانات الاعتماد عند استبدال token: `post` في النموذج، و`basic` في ترويسة Authorization |

## microsoft

| المفتاح | متغير البيئة | القيمة الافتراضية | الوصف |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | عنوان أيقونة الزر؛ إذا تُرك فارغًا، يُستخدم الحرف الأول |
| `microsoft.name` | — | Microsoft | الاسم المعروض |
| `microsoft.type` | — | oidc | نوع البروتوكول؛ حاليًا `oauth2` فقط |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | عنوان صفحة التخويل؛ المكان الذي يُوجَّه إليه المتصفح |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | عنوان استبدال token |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | عنوان جلب بيانات المستخدم |
| `microsoft.emails_url` | — | '' | عنوان جلب قائمة البريد الإلكتروني؛ إذا تُرك فارغًا لا يُستعلم عنه |
| `microsoft.scopes` | — | openid profile email | نطاقات scope المطلوبة، مفصولة بمسافات |
| `microsoft.subject_field` | — | sub | الحقل في بيانات المستخدم الذي يُستخدم كمعرّف فريد |
| `microsoft.email_field` | — | email | حقل البريد الإلكتروني |
| `microsoft.name_field` | — | name | حقل الاسم المعروض |
| `microsoft.avatar_field` | — | picture | حقل الصورة الرمزية |
| `microsoft.email_verified_field` | — | '' | حقل «هل البريد الإلكتروني مُتحقَّق منه»؛ إذا تُرك فارغًا، يُثق بالبريد الذي يعيده المزوّد |
| `microsoft.token_auth` | — | post | مكان وضع بيانات الاعتماد عند استبدال token: `post` في النموذج، و`basic` في ترويسة Authorization |

## caellabid

| المفتاح | متغير البيئة | القيمة الافتراضية | الوصف |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | عنوان أيقونة الزر؛ إذا تُرك فارغًا، يُستخدم الحرف الأول |
| `caellabid.name` | — | CaelLabID | الاسم المعروض |
| `caellabid.type` | — | oidc | نوع البروتوكول؛ حاليًا `oauth2` فقط |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | عنوان صفحة التخويل؛ المكان الذي يُوجَّه إليه المتصفح |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | عنوان استبدال token |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | عنوان جلب بيانات المستخدم |
| `caellabid.emails_url` | — | '' | عنوان جلب قائمة البريد الإلكتروني؛ إذا تُرك فارغًا لا يُستعلم عنه |
| `caellabid.scopes` | — | openid profile | نطاقات scope المطلوبة، مفصولة بمسافات |
| `caellabid.subject_field` | — | sub | الحقل في بيانات المستخدم الذي يُستخدم كمعرّف فريد |
| `caellabid.email_field` | — | email | حقل البريد الإلكتروني |
| `caellabid.name_field` | — | display_name | حقل الاسم المعروض |
| `caellabid.avatar_field` | — | avatar | حقل الصورة الرمزية |
| `caellabid.email_verified_field` | — | '' | حقل «هل البريد الإلكتروني مُتحقَّق منه»؛ إذا تُرك فارغًا، يُثق بالبريد الذي يعيده المزوّد |
| `caellabid.token_auth` | — | post | مكان وضع بيانات الاعتماد عند استبدال token: `post` في النموذج، و`basic` في ترويسة Authorization |
