<h1>GeoIP : connaître le lieu d&#39;origine d&#39;une IP</h1>

La page d'inscription pré-remplit le pays à partir de l'IP et le journal d'activité affiche le lieu de connexion. Il utilise la base GeoLite2 de MaxMind ; **la base et la dépendance PHP doivent être installées vous-même** — elles ne font pas partie du paquet de publication.

## Installation

Il est fourni avec le paquet et activé par défaut, mais **sans la dépendance, il tourne à vide** :

- `class_exists(\GeoIp2\Database\Reader::class)` vaut false → il affiche seulement « base non installée », sans erreur.
- Le fichier mmdb n'existe pas → idem.

Donc « installé mais rien ne se passe » est un comportement normal, pas une panne.

## Installer la dépendance

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **N'installez pas la 2.x** : en 2.x, quand `names` vaut null, il lève un `TypeError` et plante directement.
- Un miroir local est bien plus rapide : `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **Sites sans composer** : téléchargez les trois paquets `geoip2/geoip2`, `maxmind-db/reader` et `maxmind/web-service-common` depuis GitHub et placez-les à la main dans `vendor/`, ou n'installez tout simplement pas cette extension — elle n'est pas indispensable.

Ensuite, téléchargez la base (un compte MaxMind est requis ; GeoLite2 est gratuit) :

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**Placez-la dans `data/`** (c'est l'emplacement par défaut), pas dans `public/` — ce sont des données payantes qui ne devraient pas être téléchargeables publiquement.

## Vérifier l'état

Les administrateurs consultent `/special/geoip` : il liste la présence de la bibliothèque PHP, le chemin du mmdb, la taille du fichier, la version de la base et la date du copyright.

## Ce qu'il modifie concrètement

| Comportement | Description |
| --- | --- |
| Pré-remplir le pays à l'inscription | Ne concerne que les sites avec la fonctionnalité optionnelle `country` (`features.country`) |
| Afficher le lieu dans le journal d'activité | Ajoute une colonne pays / ville aux enregistrements de connexion |
| Ne bloque pas la connexion | Une recherche en échec reste vide ; une base cassée n'enferme personne dehors |

**Il ne modifie pas le champ pays du compte** — les utilisateurs peuvent toujours le changer à la main ; le pré-remplissage n'est qu'un confort.

## Pièges

- **Gardez la base à jour**. GeoLite2 est mise à jour chaque semaine ; laissée sans entretien, la géolocalisation au niveau de la ville dérive au bout de six mois. Écrivez un cron qui la récupère chaque mois.
- **Derrière un CDN, toutes les IP sont celles du CDN**. Si Cloudflare est devant, vous devez configurer `real_ip_header CF-Connecting-IP`, sinon tous les visiteurs apparaîtront à l'emplacement du datacenter de Cloudflare.
- **IPv6** : le mmdb le prend en charge, mais la colonne `ip_address` de la table de logs est en `varchar(45)` — ne la passez pas à 15.
- **Vie privée** : la géolocalisation par IP est considérée comme une donnée personnelle dans certaines juridictions ; mentionnez-la dans la politique de confidentialité.

## Liste de contrôle

- [ ] `composer require geoip2/geoip2:^3.4` exécuté
- [ ] `data/GeoLite2-City.mmdb` existe et ne fait pas 0 octet
- [ ] `/special/geoip` affiche « prêt »
- [ ] Le CDN transmet la vraie IP
- [ ] Un moyen de mettre à jour la base régulièrement
