# Kubernetes (k3s) deployment

The api and web run as pods in namespace `plant`. MySQL runs as a Docker container on the
same server because the MySQL image hung during first start inside k3s.
The Kubernetes `db` service points to that container through an Endpoints object.

Start the database container (once; it restarts by itself after a reboot):

    docker run -d --name plant-db-k8s --restart unless-stopped -p 3306:3306 \
      -e MYSQL_ROOT_PASSWORD=plantpass123 -e MYSQL_DATABASE=plant_db \
      -v plantdb-k8s:/var/lib/mysql \
      -v ~/plant-disease-devops/db/init.sql:/docker-entrypoint-initdb.d/init.sql:ro \
      mysql:8.0

Build and deploy:

    docker build -t plant-api:k8s ./api
    docker build -t plant-web:k8s ./web
    docker save plant-api:k8s | sudo k3s ctr images import -
    docker save plant-web:k8s | sudo k3s ctr images import -
    sudo k3s kubectl apply -f k8s/plant.yaml

Open http://APP_IP:30080
