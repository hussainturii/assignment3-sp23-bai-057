# Assignment 3 - Student Records

Hussain Raza | SP23-BAI-057 | CSC418 | Instructor Qasim Malik

PHP 8.3 and MariaDB student records application with add, search, edit and delete. SQL uses prepared statements, output is HTML escaped, forms use CSRF tokens, and records use a persistent database volume.

- Application: http://13.211.117.27:8090/
- Jenkins: http://13.211.117.27:8080/job/assignment3-sp23-bai-057/
- Tests: https://github.com/hussainturii/assignment3-tests-sp23-bai-057

## Pipeline

A GitHub push to this repository's main branch triggers Jenkins through a private webhook token. Jenkins checks out the exact pushed commit, fetches the tests repository, rebuilds the same `assignment3-web:latest` image tag, starts the PHP/MariaDB deployment, and executes 22 Selenium cases using Google Chrome in headless mode inside Docker. JUnit XML, a self-contained HTML report, application/test commit SHAs, and screenshots are archived.

Jenkins credential `gmail-smtp` stores the sender username and Gmail app password. The reporting script uses STARTTLS and gets the only recipient directly from `git log -1 --format=%ae`. No collaborator email is hard-coded. A GitHub noreply address is rejected because it cannot receive the results; committers must use their deliverable email address in their commit. An email delivery/authentication error fails the build visibly.

The app remains running after a successful pipeline. For evaluation it is stopped initially, so the instructor's push starts it. The MariaDB volume remains intact when containers are stopped.

## Local or EC2 execution

Create a private environment file containing `DB_PASSWORD` and `DB_ROOT_PASSWORD`, with strong random values. Keep it outside this repository.

```sh
docker compose --env-file /path/to/private.env build web
docker compose --env-file /path/to/private.env up -d --wait
docker build -t assignment3-tests:latest /path/to/tests
mkdir -p reports && chmod 777 reports
docker run --rm --network host --shm-size=512m \
  -e APP_URL=http://127.0.0.1:8090 -v "$PWD/reports:/reports" assignment3-tests:latest
# Before instructor evaluation:
docker compose --env-file /path/to/private.env down
```

On Jenkins, the private database environment file is `/var/lib/jenkins/assignment3.env`. Neither it nor any Jenkins password, API token, Gmail password or webhook token belongs in this repository. The existing two-node Lab 6 Kubernetes deployment is a separate workload.

## Instructor evaluation

Accept the repository collaborator invitation and push an application commit to main. Use your deliverable email in the commit author identity (`git config user.email your-address@example.com`) so the test report reaches you. The deployment starts automatically from its initially stopped state, all Chrome cases run, and the reports are emailed only to that commit address. A private GitHub noreply commit address cannot receive Gmail messages.
