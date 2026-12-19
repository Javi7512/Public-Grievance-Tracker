# Try the local demo (fictional data only)

This example is a local development walkthrough, not a live government complaint service. Use a fresh demo database. Do not submit real names, addresses, contact information or photographs.

## 1. Start the app

Follow the Docker quick start in the [README](../README.md). Open http://127.0.0.1:8000. If you configured a different PG_LOCAL_PORT, use that port.

## 2. Citizen workflow

Register an account with a fictional name (for example, Demo Citizen), a unique username, a reserved example.invalid email and a unique password.

File a grievance using these sample values:

- Category: Road Repair
- Location: Demo Road, Ward 00 (fictional)
- Description: A fictional pothole is reported near the test crossing.
- Optional evidence: a synthetic PNG or JPG, not a photo of a person, vehicle plate or real property.

Open My Grievances and select the newly filed case. Confirm the pending status is visible. Sign out and create a second fictional account. Confirm that the second account cannot view the first account's grievance or evidence.

## 3. Administrator workflow

Create a local administrator using a distinct strong password supplied to the CLI. For Bash:

```sh
read -rs -p "New administrator password: " ADMIN_PASSWORD; echo
printf '%s\n' "$ADMIN_PASSWORD" | docker compose exec -T app php scripts/create-admin.php demo-admin admin@example.invalid
unset ADMIN_PASSWORD
```

For PowerShell, read a masked password and transfer it to stdin:

```powershell
$secret = Read-Host "New administrator password" -AsSecureString
$plain = [System.Net.NetworkCredential]::new("", $secret).Password
$plain | docker compose exec -T app php scripts/create-admin.php demo-admin admin@example.invalid
Remove-Variable plain, secret
```

Use a unique, locally chosen password (12–72 bytes); this guide intentionally provides no default. If the administrator already exists, choose a different username and email for the test or sign in to the existing local administrator.

Sign in as the administrator, open the citizen's complaint, assign Public Works, and post a fictional resolution. Sign in again as the first citizen and confirm their case reflects the updated status. The app does not send real notices or contact government agencies.

## 4. Give useful feedback

Open a bug or feature issue with the branch or version, OS, browser, installation method, concise reproduction steps, expected result and actual result. A screenshot of fictional data is useful. Report security issues privately as described in SECURITY.md.

We especially welcome feedback on first-run installation, browser/mobile usability and accessibility. Please do not star, fork or submit empty PRs solely to inflate project metrics.

## 5. Stop

Use `docker compose down` to stop the stack while preserving local demo records. Use `docker compose down --volumes` only if you want to permanently remove those records and uploaded files.
