<h1>GeoIP</h1>

Recherche le pays et la localisation par IP, utilisé à deux endroits : pré-remplir le pays sur la page d'inscription (nécessite la fonctionnalité `country`) et afficher la localisation de connexion dans le journal d'activité.

**La dépendance et la base de données ne sont pas dans le paquet de version** — vous devez les installer vous-même. Sans elles, la fonctionnalité se dégrade silencieusement ; les pages fonctionnent normalement.

## Trois étapes

```bash
# 1. 装库（别装 2.x，names 为 null 时会 fatal）
composer require geoip2/geoip2:^3.4

# 2. 下 mmdb（要 MaxMind 账号，GeoLite2 免费）
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

# 3. 看状态
# 管理员打开 /special/geoip
```

Le plugin est activé dans `enabled` par défaut. Mettez le mmdb dans `data/`, **pas dans `public/`**.

## Comportement de dégradation

| Situation | Comportement |
| --- | --- |
| Plugin non activé | pas de pré-remplissage ; le journal affiche « emplacement inconnu » |
| `geoip2` non installé | idem ; `/special/geoip` affiche la bibliothèque manquante |
| mmdb manquant / corrompu | idem ; `[GeoIP]` dans le journal |
| Intranet / IP locale | « local » ou « emplacement inconnu » |

**L'inscription et la connexion ne sont pas affectées** ; c'est juste une fonctionnalité de confort en moins.

## Détails

Versions des dépendances, mises à jour du mmdb, vraies IP derrière un CDN, notes de confidentialité : voir [plugin officiel / GeoIP](plugins/geoip.nomen).
