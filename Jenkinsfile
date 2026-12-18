pipeline {
  agent any
  options { timestamps(); timeout(time: 45, unit: 'MINUTES') }
  triggers { pollSCM('H/5 * * * *') }
  environment {
    APP_IP  = '13.206.235.46'
    APP_URL = 'http://13.206.235.46'
    APP_PRIVATE = 'http://172.31.47.166'
    SONAR_URL = 'http://172.31.47.166:9000'
  }
  stages {
    stage('Checkout') {
      steps { checkout scm }
    }
    stage('Security Scan - Trivy') {
      steps {
        sh """docker run --rm -v jenkins_home:/var/jenkins_home -v trivy-cache:/root/.cache aquasec/trivy:latest fs --scanners vuln,secret,misconfig --severity HIGH,CRITICAL --exit-code 0 ${WORKSPACE}"""
      }
    }
    stage('SonarQube Analysis') {
      steps {
        withCredentials([string(credentialsId: 'sonar-token', variable: 'SONAR_TOKEN')]) {
          sh '''docker run --rm -v jenkins_home:/var/jenkins_home -w "$WORKSPACE" -e SONAR_HOST_URL="$SONAR_URL" -e SONAR_TOKEN="$SONAR_TOKEN" sonarsource/sonar-scanner-cli:latest -Dsonar.working.directory=/tmp/scannerwork'''
        }
      }
    }
    stage('Build, Trivy Image Gate, Deploy') {
      steps {
        sshagent(['app-ssh']) {
          sh """ssh -o StrictHostKeyChecking=no ubuntu@${APP_IP} 'cd ~/plant-disease-devops && git pull origin main && docker compose build && for i in \$(docker compose config --images | grep -v mysql); do docker run --rm -v /var/run/docker.sock:/var/run/docker.sock -v trivy-cache:/root/.cache aquasec/trivy:latest image --severity CRITICAL --ignore-unfixed --exit-code 1 --quiet \$i || exit 1; done && docker compose up -d && for i in \$(seq 1 40); do curl -sf localhost:5000/health && exit 0; sleep 5; done; docker compose logs api --tail 40; exit 1'"""
        }
      }
    }
    stage('Wait for App') {
      steps {
        sh 'for i in $(seq 1 30); do curl -sf http://$APP_IP/ > /dev/null && exit 0; sleep 10; done; exit 1'
      }
    }
    stage('Selenium Tests') {
      steps {
        sh '''
          docker rm -f selenium || true
          docker network create plantnet || true
          docker run -d --name selenium --network plantnet --shm-size=2g selenium/standalone-chrome:latest
          sleep 40
          docker run --rm --network plantnet -v jenkins_home:/var/jenkins_home -w "$WORKSPACE/tests" -e APP_URL="$APP_PRIVATE" -e SELENIUM_URL=http://selenium:4444 python:3.11-slim sh -c "pip install -q selenium pytest pillow && pytest -v -s --junitxml=report.xml"
        '''
      }
    }
  }
  post {
    always {
      sh 'docker rm -f selenium || true; docker network rm plantnet || true'
      junit allowEmptyResults: true, testResults: 'tests/report.xml'
    }
  }
}







