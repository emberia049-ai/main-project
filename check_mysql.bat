@echo off
mysql -h 127.0.0.1 -P 3307 -u root -e "SELECT VERSION();" 2>&1