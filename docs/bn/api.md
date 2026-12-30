<h1>সাইট API</h1>

`/nomen-api` একটি শুধু-পঠনযোগ্য ইন্টারফেস, যার মাধ্যমে প্রোগ্রামগুলো ডেটা পড়ে; প্যারামিটারগুলো MediaWiki-এর রীতি অনুসরণ করে: `action=query` এর সাথে `meta` / `list` / `titles`। উত্তর সবসময় JSON হয়, নির্দিষ্ট আকারে `{...}`; অনুরোধের হেডারের সাথে কোনো আলোচনা হয় না। সাহায্যের বর্ণনা, মডিউলের বর্ণনা এবং ত্রুটির বার্তা সবসময় ইংরেজিতে থাকে, সাইটের ভাষা যাই হোক।

## মৌলিক ব্যবহার

```bash
curl -s 'https://your-site.example/nomen-api?action=help'

curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| প্যারামিটার | বিবরণ |
| --- | --- |
| `action` | `query` / `help` / প্লাগইন নিবন্ধিত action; না পাঠালে `help`-এর সমান |
| `format` | শুধু `json` সমর্থিত (অন্য মান 400 দেয়) |
| `meta` | সাইট-স্তরের তথ্যের মডিউল |
| `list` | তালিকা মডিউল; `limit` / `offset` সমর্থন করে |
| `titles` / `prop` | শিরোনাম অনুযায়ী ফিল্ড নেয়; একাধিক মান `\|` দিয়ে আলাদা করা হয় |

**অ্যারে প্যারামিটারগুলো বাদ দেওয়া হয়** (যেমন `?x[]=1`); সব মান স্ট্রিং হিসেবে গণ্য হয়।

## মূল মডিউল

| মডিউল | রূপ | বিষয়বস্তু |
| --- | --- | --- |
| `meta=siteinfo` | query | সাইটের নাম, ঠিকানা, ভাষা, সংস্করণ, লোগো |
| `meta=version` | query | প্রোগ্রামের সংস্করণ (`product` / `version` / `url`) |
| `list=allpages` | query | প্রকাশিত Pages পৃষ্ঠা (Pages প্লাগইন প্রয়োজন) |
| `list=search` | query | প্রকাশিত পৃষ্ঠা খুঁজুন (Search প্লাগইন প্রয়োজন) |
| `prop=info` | titles | পৃষ্ঠার মেটা তথ্য |
| `prop=content` | titles | পৃষ্ঠার মূল লেখা, সাথে `contentmodel` (`markdown` বা `nomencode`) |
| `prop=revisions` | titles | পৃষ্ঠার ইতিহাস (Pages প্লাগইন প্রয়োজন) |

`allpages` / `info` / `content` / `revisions` Pages প্লাগইন নিবন্ধন করে, `search` Search প্লাগইন; সংশ্লিষ্ট প্লাগইন না থাকলে তার মডিউলগুলো থাকে না। `meta=siteinfo`-এর `siprop` নেয় `general` / `extensions` / `skins` / `rights`; `rights` `groups`-ও দেয়।

`allpages` ও `info`-এর প্রতিটি পৃষ্ঠা এন্ট্রিতে থাকে `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at`, `updated_at`। `prop=revisions` নতুন থেকে পুরনো ক্রমে সংস্করণ দেয়; `content=1` দিলে প্রতিটি সংস্করণের লেখা ও ফরম্যাট যোগ হয়। ইতিহাস প্রকাশ্য কি না তা Pages-এর `history` সেটিং অনুসরণ করে।

## রেট সীমা ও অনুমতি

- **পুরো সাইটে প্রতি মিনিটে প্রতি IP-এর জন্য 120টি অনুরোধ**; তার বেশি হলে 429 + `Retry-After`।
- অ্যাক্সেস হতে পারে `public` (যে কেউ), `admin` (অ্যাডমিন সেশন বা অ্যাডমিন OAuth Bearer টোকেন), বা `users.manage`-এর মতো একটি ক্ষমতার নাম (সেশন বা OAuth টোকেনের অ্যাকাউন্টের সেই ক্ষমতা থাকতে হবে)।
- ভুল বানানে লেখা অনুমতি-নামের প্লাগইন মডিউল **সরাসরি 500** দেয়; ডিফল্টভাবে পাস হয় না।

## মূল টগল

`api.nomen_api` অ্যাডমিন প্যানেলের সেটিংসে আছে, ডিফল্টভাবে চালু। বন্ধ করলে পুরো `/nomen-api` 404 দেয় — প্লাগইন নিবন্ধিত মডিউলগুলোও।

সাইট যদি বাইরের প্রোগ্রাম দিয়ে এই ইন্টারফেসে যুক্ত হয়, বন্ধ করার আগে নিশ্চিত করুন।

## ত্রুটি

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | অর্থ |
| --- | --- |
| `badvalue` | অবৈধ প্যারামিটার (যেমন `format=xml`) |
| `missingparam` | প্রয়োজনীয় প্যারামিটার নেই |
| `nosuchaction` | এমন action নেই |
| `unknownmodule` | এমন meta / list / prop মডিউল নেই |
| `toomanyvalues` | এক অনুরোধে অনেক বেশি শিরোনাম |
| `ratelimited` | রেট সীমায় পৌঁছেছে |
| `api-disabled` | মাস্টার সুইচ বন্ধ |
| `permissiondenied` | যথেষ্ট অনুমতি নেই |
| `internalerror` | প্লাগইন ভুল অনুমতির নাম বা অ্যাক্সেস স্তর লিখেছে |

## নিজের মডিউল যোগ করা

দেখুন [প্লাগইন ডেভেলপমেন্ট / সাইট API](plugin-dev/api.nomen)।

## যে সাইটে URL রিরাইটিং নেই

ঠিকানাটি হয়ে যায়:

```
/index.php?page=nomen-api&action=query&list=allpages
```

`page=nomen-api` অংশটি রুট; এর পরে থাকা প্যারামিটারগুলো স্বাভাবিক মোডের মতোই কাজ করে।

## সংস্করণ ও রিলিজ ফিড

এগুলো দুটি ছোট ইন্টারফেস, `/nomen-api` থেকে স্বাধীন:

| এন্ডপয়েন্ট | বিবরণ |
| --- | --- |
| `GET /api/version` | এই সাইট যে সংস্করণ আসলে চালাচ্ছে (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | অফিসিয়াল রিলিজ ফিড, অফিসিয়াল সাইটের `official` প্লাগইন সরবরাহ করে; সাধারণ সাইটে ডিফল্টভাবে থাকে না |

রিলিজ ফিড যা দেয়:

```json
{
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` নতুন থেকে পুরনো ক্রমে; `support` মাইনর সংস্করণ অনুযায়ী সাজানো।

`priority` হলো `security` / `critical` / `normal` / `feature`। স্বয়ংক্রিয় আপডেটের নিয়ম দেখুন [স্বয়ংক্রিয় আপডেট](ops/auto-update.nomen)।

## সাধারণ ভুল

- **`formatversion`**: উত্তরের আকার সবসময় `formatversion=2` শৈলীর (অবজেক্টের অ্যারে); `formatversion` প্যারামিটার চেনা হয় না।
- **`continue`**: তালিকা পুরো না এলে `continue` দেওয়া হয়; ক্লায়েন্ট তা দিয়ে পাতা ঘুরায়, নিজে offset হিসাব করবেন না।
- **`titles`-এ একবারে অনেক শিরোনাম**: কয়েক ডজন সমস্যা নয়; হাজারের বেশি হলে টাইমআউট হবে — ভাগে ভাগে পাঠান।
- **OAuth টোকেনসহ `admin` মডিউল**: টোকেন অ্যাডমিন অ্যাকাউন্ট থেকে জারি করা আবশ্যক; সাধারণ ব্যবহারকারীর টোকেনও 403 দেয়।

## চেকলিস্ট

- [ ] `action=help` মডিউল তালিকাভুক্ত করতে পারে
- [ ] বাইরের প্রোগ্রাম `/nomen-api` ব্যবহার করে, সরাসরি ডেটাবেস পড়ে না
- [ ] রেট সীমা যথেষ্ট (120টি অনুরোধ/মিনিট/IP)
- [ ] মূল টগল বন্ধ করার আগে যোগাযোগ করা হয়েছে
- [ ] ব্যক্তিগত ডেটার মডিউলগুলো সব `admin` চিহ্নিত
