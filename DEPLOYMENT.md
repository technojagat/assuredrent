# AssuredRent deployment

| Branch | GitHub environment | Hostinger site |
| --- | --- | --- |
| `dev` | `dev` | `https://dev.assuredrent.com` |
| `prod` | `prod` | `https://assuredrent.com` |

Both branches start from verified copies of their live Hostinger code. The workflow runs CI on pull requests and pushes. A push deploys after CI once that branch's GitHub environment is enabled for cutover.

Each environment uses its own restricted SSH key. The deployment checks the live version of every affected file before writing. It checks the homepage and login page after updating files and restores the affected files if those checks fail.

Hostinger keeps its own environment configuration, uploads, storage, and database. Release database migrations and Composer dependency changes separately. Revert an application change on its deployment branch to roll it back.

The GitHub environment stores the SSH private key as `HOSTINGER_DEPLOY_KEY` and the SSH destination as `HOSTINGER_DESTINATION`. Set `HOSTINGER_KNOWN_HOSTS` to the verified Hostinger host key and set `HOSTINGER_DEPLOY_ENABLED` to `true` after verifying the destination and starting revision.
