# Master-Master MySQL + HAProxy + Apache/PHP (local)

## Test HA
- docker stop db1 → rafraîchissez → continue
- docker stop web1 → le trafic passe sur web2
- Voir données : docker exec -it db1 mysql -uroot -proot appdb -e "SELECT * FROM visits;"

Mot de passe root = root

## Pour 2 vrais PC
Remplacez les noms (db1 → 192.168.x.x) dans les .cfg et dans index.php