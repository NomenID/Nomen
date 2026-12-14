# हुक: एडमिन

> यह पृष्ठ `code-scripts/docgen.php` द्वारा जनरेट किया गया है; कोड बदलने के बाद इसे फिर से जनरेट करें — हाथ से किए गए बदलाव अधिलेखित हो जाएँगे।
>
> स्रोत: `docs-internal/docmeta/hooks.json` और कोड में `Hooks::filter` / `Hooks::emit` कॉल साइट

## इस समूह के हुक

| हुक | प्रकार | आर्ग्युमेंट | कब |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | ऐप का विवरण लौटाए जाने से पहले |
| `admin.apps.list` | filter | apps | ऐप की सूची लौटाए जाने से पहले |
| `admin.dashboard.cards` | filter | cards, stats | डैशबोर्ड सांख्यिकी कार्ड |
| `admin.dashboard.data` | filter | data, admin | डैशबोर्ड का पूरा पेलोड लौटाए जाने से पहले |
| `admin.dashboard.news` | filter | items, context | डैशबोर्ड समाचार कार्ड |
| `admin.dashboard.online` | filter | online | डैशबोर्ड ऑनलाइन उपयोगकर्ता |
| `admin.dashboard.recent_logs` | filter | rows | डैशबोर्ड हाल की गतिविधि |
| `admin.dashboard.site` | filter | site | डैशबोर्ड साइट सूचना ब्लॉक |
| `admin.dashboard.stats` | filter | stats, context | डैशबोर्ड सांख्यिकी तैयार होने के बाद (context.today साइट के टाइमज़ोन में आज 00:00 UTC है) |
| `admin.logs.rows` | filter | rows | गतिविधि लॉग सूची लौटाए जाने से पहले |
| `admin.menu.items` | filter | items | एडमिन साइडबार मेनू तैयार होने के बाद |
| `admin.mounts.list` | filter | mounts | माउंट पॉइंट सूची लौटाए जाने से पहले |
| `admin.permissions.grid` | filter | grid | एडमिन के «अनुमतियाँ» पृष्ठ का मैट्रिक्स डेटा तैयार होने के बाद; लौटाया गया ऐरे सीधे API प्रतिक्रिया के रूप में उपयोग होता है |
| `admin.plugin.page.body` | filter | html, slug, page, tab | प्लगइन एडमिन पृष्ठ रेंडर होने से पहले |
| `admin.recovery.detail` | filter | payload, request, user | पुनर्प्राप्ति टिकट का विवरण लौटाए जाने से पहले |
| `admin.settings.data` | filter | payload | साइट सेटिंग्स पृष्ठ डेटा |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | साइट सेटिंग्स सहेजे जाने के बाद |
| `admin.shell.props` | filter | props, adminId | एडमिन SPA प्रारंभिक डेटा |
| `admin.site_health.tests` | filter | tests, context | साइट स्वास्थ्य परीक्षण सूची |
| `admin.user.created` | run | userId, adminId | एडमिन द्वारा एडमिन क्षेत्र में सीधे खाता बनाने के बाद |
| `admin.user.detail` | filter | payload, userId, user, admin | उपयोगकर्ता का विवरण लौटाए जाने से पहले |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | एडमिन क्षेत्र में किसी उपयोगकर्ता के समूह बदलने के बाद; `groups` समूह नामों की नई सूची है, `oldGroups` पहले जैसा था |
| `admin.user.role_changed` | run | userId, role, adminId | एडमिन द्वारा एडमिनिस्ट्रेटर भूमिका प्रदान या रद्द करने के बाद |
| `admin.user.status_changed` | run | userId, status, adminId | एडमिन द्वारा खाता सक्षम या अक्षम करने के बाद |
| `admin.users.data` | filter | data, admin | उपयोगकर्ता सूची का पूरा पेलोड लौटाए जाने से पहले |
| `admin.users.filters` | filter | filters, context | उपयोगकर्ता सूची फ़िल्टर विकल्प |
| `admin.users.query` | filter | query, admin | उपयोगकर्ता सूची क्वेरी से पहले (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | उपयोगकर्ता सूची लौटाए जाने से पहले |
| `admin.users.sorts` | filter | sorts, context | उपयोगकर्ता सूची सॉर्ट विकल्प |

## कॉल साइट

### admin.apps.detail

- प्रकार: filter
- आर्ग्युमेंट: app, clientId
- कब: ऐप का विवरण लौटाए जाने से पहले
- कॉल साइट:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- प्रकार: filter
- आर्ग्युमेंट: apps
- कब: ऐप की सूची लौटाए जाने से पहले
- कॉल साइट:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- प्रकार: filter
- आर्ग्युमेंट: cards, stats
- कब: डैशबोर्ड सांख्यिकी कार्ड
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- प्रकार: filter
- आर्ग्युमेंट: data, admin
- कब: डैशबोर्ड का पूरा पेलोड लौटाए जाने से पहले
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- प्रकार: filter
- आर्ग्युमेंट: items, context
- कब: डैशबोर्ड समाचार कार्ड
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- प्रकार: filter
- आर्ग्युमेंट: online
- कब: डैशबोर्ड ऑनलाइन उपयोगकर्ता
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- प्रकार: filter
- आर्ग्युमेंट: rows
- कब: डैशबोर्ड हाल की गतिविधि
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- प्रकार: filter
- आर्ग्युमेंट: site
- कब: डैशबोर्ड साइट सूचना ब्लॉक
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- प्रकार: filter
- आर्ग्युमेंट: stats, context
- कब: डैशबोर्ड सांख्यिकी तैयार होने के बाद (context.today साइट के टाइमज़ोन में आज 00:00 UTC है)
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- प्रकार: filter
- आर्ग्युमेंट: rows
- कब: गतिविधि लॉग सूची लौटाए जाने से पहले
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- प्रकार: filter
- आर्ग्युमेंट: items
- कब: एडमिन साइडबार मेनू तैयार होने के बाद
- कॉल साइट:
  - `src/Admin.php` (filter)

### admin.mounts.list

- प्रकार: filter
- आर्ग्युमेंट: mounts
- कब: माउंट पॉइंट सूची लौटाए जाने से पहले
- कॉल साइट:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- प्रकार: filter
- आर्ग्युमेंट: grid
- कब: एडमिन के «अनुमतियाँ» पृष्ठ का मैट्रिक्स डेटा तैयार होने के बाद; लौटाया गया ऐरे सीधे API प्रतिक्रिया के रूप में उपयोग होता है
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- प्रकार: filter
- आर्ग्युमेंट: html, slug, page, tab
- कब: प्लगइन एडमिन पृष्ठ रेंडर होने से पहले
- कॉल साइट:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- प्रकार: filter
- आर्ग्युमेंट: payload, request, user
- कब: पुनर्प्राप्ति टिकट का विवरण लौटाए जाने से पहले
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- प्रकार: filter
- आर्ग्युमेंट: payload
- कब: साइट सेटिंग्स पृष्ठ डेटा
- कॉल साइट:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- प्रकार: run
- आर्ग्युमेंट: policy, backend, adminId, apiEnabled
- कब: साइट सेटिंग्स सहेजे जाने के बाद
- कॉल साइट:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- प्रकार: filter
- आर्ग्युमेंट: props, adminId
- कब: एडमिन SPA प्रारंभिक डेटा
- कॉल साइट:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- प्रकार: filter
- आर्ग्युमेंट: tests, context
- कब: साइट स्वास्थ्य परीक्षण सूची
- कॉल साइट:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- प्रकार: run
- आर्ग्युमेंट: userId, adminId
- कब: एडमिन द्वारा एडमिन क्षेत्र में सीधे खाता बनाने के बाद
- कॉल साइट:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- प्रकार: filter
- आर्ग्युमेंट: payload, userId, user, admin
- कब: उपयोगकर्ता का विवरण लौटाए जाने से पहले
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- प्रकार: run
- आर्ग्युमेंट: userId, groups, oldGroups, actorId
- कब: एडमिन क्षेत्र में किसी उपयोगकर्ता के समूह बदलने के बाद; `groups` समूह नामों की नई सूची है, `oldGroups` पहले जैसा था
- कॉल साइट:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- प्रकार: run
- आर्ग्युमेंट: userId, role, adminId
- कब: एडमिन द्वारा एडमिनिस्ट्रेटर भूमिका प्रदान या रद्द करने के बाद
- कॉल साइट:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- प्रकार: run
- आर्ग्युमेंट: userId, status, adminId
- कब: एडमिन द्वारा खाता सक्षम या अक्षम करने के बाद
- कॉल साइट:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- प्रकार: filter
- आर्ग्युमेंट: data, admin
- कब: उपयोगकर्ता सूची का पूरा पेलोड लौटाए जाने से पहले
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- प्रकार: filter
- आर्ग्युमेंट: filters, context
- कब: उपयोगकर्ता सूची फ़िल्टर विकल्प
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- प्रकार: filter
- आर्ग्युमेंट: query, admin
- कब: उपयोगकर्ता सूची क्वेरी से पहले (select / from / where / params / order / limit / offset)
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- प्रकार: filter
- आर्ग्युमेंट: rows
- कब: उपयोगकर्ता सूची लौटाए जाने से पहले
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- प्रकार: filter
- आर्ग्युमेंट: sorts, context
- कब: उपयोगकर्ता सूची सॉर्ट विकल्प
- कॉल साइट:
  - `controllers/AdminController.php` (filter)

