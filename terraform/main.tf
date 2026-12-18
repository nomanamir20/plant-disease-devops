terraform {
  required_providers {
    docker = {
      source  = "kreuzwerker/docker"
      version = "~> 3.0"
    }
  }
}

variable "app_ip" {
  default = "13.206.235.46"
}

variable "key_path" {
  default = "/home/dell/.ssh/key3.pem"
}

variable "db_password" {
  default   = "plantpass123"
  sensitive = true
}

provider "docker" {
  host     = "ssh://ubuntu@${var.app_ip}:22"
  ssh_opts = ["-i", var.key_path, "-o", "StrictHostKeyChecking=no", "-o", "UserKnownHostsFile=/dev/null"]
}

resource "docker_image" "mysql" {
  name         = "mysql:8.0"
  keep_locally = true
}

resource "docker_volume" "db" {
  name = "plantdb-tf"
}

resource "docker_container" "db" {
  name    = "plant-db-tf"
  image   = docker_image.mysql.image_id
  restart = "unless-stopped"

  env = [
    "MYSQL_ROOT_PASSWORD=${var.db_password}",
    "MYSQL_DATABASE=plant_db",
  ]

  ports {
    internal = 3306
    external = 3306
  }

  volumes {
    volume_name    = docker_volume.db.name
    container_path = "/var/lib/mysql"
  }

  upload {
    file    = "/docker-entrypoint-initdb.d/init.sql"
    content = file("${path.module}/../db/init.sql")
  }
}

output "db_container" {
  value = docker_container.db.name
}
