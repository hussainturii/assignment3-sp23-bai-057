pipeline {
    agent any
    options {
        skipDefaultCheckout(true)
        disableConcurrentBuilds()
        timestamps()
        timeout(time: 20, unit: 'MINUTES')
        buildDiscarder(logRotator(numToKeepStr: '10'))
    }
    triggers {
        GenericTrigger(
            genericVariables: [
                [key: 'PUSH_SHA', value: '$.after'],
                [key: 'PUSH_REF', value: '$.ref'],
                [key: 'PUSH_REPO', value: '$.repository.full_name']
            ],
            tokenCredentialId: 'assignment3-webhook-token',
            causeString: 'GitHub application push: $PUSH_SHA',
            printContributedVariables: false,
            printPostContent: false,
            regexpFilterText: '$PUSH_REPO:$PUSH_REF',
            regexpFilterExpression: '^hussainturii/assignment3-sp23-bai-057:refs/heads/main$'
        )
    }
    environment {
        APP_URL = 'http://127.0.0.1:8090'
        COMPOSE_ENV = '/var/lib/jenkins/assignment3.env'
    }
    stages {
        stage('Checkout application and tests') {
            steps {
                checkout scm
                script {
                    if (env.PUSH_SHA?.trim()) {
                        if (!(env.PUSH_SHA ==~ /[a-f0-9]{40}/)) { error('Invalid push SHA') }
                        sh 'git fetch origin "$PUSH_SHA" && git checkout --detach "$PUSH_SHA"'
                    }
                }
                sh 'rm -rf reports && mkdir -p reports && chmod 777 reports'
                dir('test-code') {
                    git branch: 'main', url: 'https://github.com/hussainturii/assignment3-tests-sp23-bai-057.git'
                    sh 'git rev-parse HEAD > ../reports/test-code-commit.txt'
                }
                sh 'git rev-parse HEAD > reports/application-commit.txt'
            }
        }
        stage('Build updated application image') {
            steps {
                sh '''docker compose --env-file "$COMPOSE_ENV" -f compose.yml config --quiet
                    docker compose --env-file "$COMPOSE_ENV" -f compose.yml build --pull web
                    docker run --rm --entrypoint sh assignment3-web:latest -c 'for f in /var/www/html/*.php; do php -l "$f" || exit 1; done'
                '''
            }
        }
        stage('Deploy PHP and MariaDB') {
            steps {
                sh '''docker compose --env-file "$COMPOSE_ENV" -f compose.yml up -d --wait --wait-timeout 180
                    curl --fail --silent "$APP_URL/health.php"
                '''
            }
        }
        stage('Containerized headless Chrome Selenium tests') {
            steps {
                sh '''docker build -t assignment3-tests:latest test-code
                    docker run --rm --network host --shm-size=512m \\
                      -e APP_URL="$APP_URL" -v "$WORKSPACE/reports:/reports" \\
                      assignment3-tests:latest
                '''
            }
        }
    }
    post {
        always {
            junit allowEmptyResults: true, testResults: 'reports/junit.xml'
            archiveArtifacts artifacts: 'reports/**/*', allowEmptyArchive: true
            script {
                if (fileExists('scripts/send_results.py')) {
                    withEnv(["BUILD_RESULT=${currentBuild.currentResult}"]) {
                        withCredentials([usernamePassword(credentialsId: 'gmail-smtp', usernameVariable: 'SMTP_USERNAME', passwordVariable: 'SMTP_PASSWORD')]) {
                            sh 'python3 scripts/send_results.py'
                        }
                    }
                }
            }
        }
        unsuccessful {
            sh 'docker compose --env-file "$COMPOSE_ENV" -f compose.yml logs --tail 60 || true'
        }
    }
}
