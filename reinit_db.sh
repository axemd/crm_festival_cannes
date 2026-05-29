#!/bin/bash
echo "Re-initialisation de la base de données..."
php bin/console doctrine:database:drop --force --if-exists
php bin/console doctrine:database:create
php bin/console doctrine:schema:create
php bin/console doctrine:fixtures:load -n
echo "Terminé ! Utilisateur admin (admin/admin) créé."
