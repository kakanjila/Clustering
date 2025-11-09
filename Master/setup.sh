#!/bin/bash
# setup.sh
set -e

echo "Attente MySQL (max 5 min)..."
for i in {1..60}; do
  if docker exec db1 mysql -uroot -proot -e "SELECT 1" &>/dev/null; then
    echo "db1 OK"
    break
  fi
  echo "Attente db1... ($i/60)"
  sleep 5
done

for i in {1..60}; do
  if docker exec db2 mysql -uroot -proot -e "SELECT 1" &>/dev/null; then
    echo "db2 OK"
    break
  fi
  echo "Attente db2... ($i/60)"
  sleep 5
done

echo "Création users..."
docker exec db1 mysql -uroot -proot -e "CREATE USER IF NOT EXISTS 'repl'@'%' IDENTIFIED WITH mysql_native_password BY 'replpass'; GRANT REPLICATION SLAVE ON *.* TO 'repl'@'%';"
docker exec db1 mysql -uroot -proot -e "CREATE USER IF NOT EXISTS 'app'@'%' IDENTIFIED WITH mysql_native_password BY 'apppass'; GRANT ALL ON appdb.* TO 'app'@'%';"
docker exec db2 mysql -uroot -proot -e "CREATE USER IF NOT EXISTS 'repl'@'%' IDENTIFIED WITH mysql_native_password BY 'replpass'; GRANT REPLICATION SLAVE ON *.* TO 'repl'@'%';"

echo "Réplication..."
FILE1=$(docker exec db1 mysql -uroot -proot -N -e "SHOW MASTER STATUS" | awk '{print $1}')
POS1=$(docker exec db1 mysql -uroot -proot -N -e "SHOW MASTER STATUS" | awk '{print $2}')
FILE2=$(docker exec db2 mysql -uroot -proot -N -e "SHOW MASTER STATUS" | awk '{print $1}')
POS2=$(docker exec db2 mysql -uroot -proot -N -e "SHOW MASTER STATUS" | awk '{print $2}')

docker exec db2 mysql -uroot -proot -e "STOP SLAVE; RESET SLAVE ALL; CHANGE MASTER TO MASTER_HOST='db1', MASTER_USER='repl', MASTER_PASSWORD='replpass', MASTER_LOG_FILE='$FILE1', MASTER_LOG_POS=$POS1; START SLAVE;"
docker exec db1 mysql -uroot -proot -e "STOP SLAVE; RESET SLAVE ALL; CHANGE MASTER TO MASTER_HOST='db2', MASTER_USER='repl', MASTER_PASSWORD='replpass', MASTER_LOG_FILE='$FILE2', MASTER_LOG_POS=$POS2; START SLAVE;"

docker exec db1 mysql -uroot -proot appdb -e "CREATE TABLE IF NOT EXISTS visits (id INT AUTO_INCREMENT PRIMARY KEY, visit_time DATETIME DEFAULT CURRENT_TIMESTAMP, server VARCHAR(50));"

echo "Terminé ! Ouvrez http://localhost:8081"