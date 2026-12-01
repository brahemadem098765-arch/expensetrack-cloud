# -*- mode: ruby -*-
# PARTIE 1 (locale) : 2 VM isolées = architecture 2-tiers
#   db  : MySQL            192.168.56.11
#   web : Apache + PHP     192.168.56.10  (http://localhost:8080 depuis l'hôte)
# Lancer :  vagrant up   (la VM db est créée avant la VM web)
Vagrant.configure("2") do |config|
  config.vm.box = "ubuntu/jammy64"

  config.vm.define "db" do |db|
    db.vm.hostname = "expensetrack-db"
    db.vm.network "private_network", ip: "192.168.56.11"
    db.vm.provider "virtualbox" do |vb|
      vb.name = "expensetrack-db"; vb.memory = 1024; vb.cpus = 1
    end
    db.vm.provision "shell", path: "scripts/provision-db.sh", args: ["192.168.56.10", "ChangeMe_2026!"]
  end

  config.vm.define "web" do |web|
    web.vm.hostname = "expensetrack-web"
    web.vm.network "private_network", ip: "192.168.56.10"
    web.vm.network "forwarded_port", guest: 80, host: 8080
    web.vm.provider "virtualbox" do |vb|
      vb.name = "expensetrack-web"; vb.memory = 1024; vb.cpus = 1
    end
    web.vm.provision "shell", path: "scripts/provision-web.sh", args: ["192.168.56.11", "ChangeMe_2026!", "/vagrant/ExpenseTrack", "--seed"]
  end
end
