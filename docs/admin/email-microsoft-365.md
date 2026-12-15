# Sending e-mail through Microsoft 365

Exchange Online is retiring Basic authentication for SMTP AUTH: at the end of December 2026 it is
switched off by default for existing tenants, where administrators can switch it back on for the
time being, and unavailable by default for new ones. Microsoft announces the final removal date in
the second half of 2027. A HumHub that logs in to `smtp.office365.com` with a user name and
password then stops sending mail. Instead, HumHub can send through the Microsoft Graph API, signed
in with OAuth as an app of the organisation's Microsoft Entra ID.

## Register the app

1. In the Microsoft Entra admin center, *App registrations → New registration*: a name such as
   "HumHub", *Accounts in this organizational directory only*, no redirect URI.
2. Note the *Application (client) ID* and the *Directory (tenant) ID* from its overview.
3. *Certificates & secrets → New client secret*. Copy the secret's *Value*, it is shown only once,
   and note its expiry date: once the secret has expired, HumHub can no longer send, so renew it in
   time.

## Allow the app to send from one mailbox

HumHub sends from its *E-mail sender address* (*Administration → Settings → Advanced → E-Mail*).
It has to be a mailbox of the tenant; a shared mailbox needs no licence up to 50 GB. A module that
sets a sender address of its own can only send from a mailbox of the tenant as well.

Allow the app to send from this mailbox only, with
[RBAC for Applications](https://learn.microsoft.com/exchange/permissions-exo/application-rbac) in
Exchange Online PowerShell (`Connect-ExchangeOnline`). The application ID and the object ID come
from *Enterprise applications*, not from the app registration, which shows a different object ID.

```powershell
New-ServicePrincipal -AppId <application ID> -ObjectId <object ID> -DisplayName "HumHub"
New-ManagementScope -Name "HumHub sender" -RecipientRestrictionFilter "PrimarySmtpAddress -eq 'humhub@example.com'"
New-ManagementRoleAssignment -App <object ID> -Role "Application Mail.Send" -CustomResourceScope "HumHub sender"
Test-ServicePrincipalAuthorization -Identity <object ID> -Resource humhub@example.com
```

Do not add the Microsoft Graph permission `Mail.Send` under *API permissions* as well. Granted
there, it covers every mailbox of the organisation, and Exchange adds it to the scoped assignment
instead of limiting it.

## Configure HumHub

Under *Administration → Settings → Advanced → E-Mail*, set *Mail Transport Type* to *Custom DSN*
and enter:

```
microsoftgraph+api://<application ID>:<client secret>@default?tenantId=<directory ID>&noSave=true
```

`noSave=true` keeps the mails out of the mailbox's *Sent Items*. If the secret contains characters
other than letters, digits and `-._~`, URL-encode them. Saving the form sends a test mail to your
own address.

## Limits

- Exchange Online lets one mailbox send to 10,000 recipients a day, and the tenant as a whole has a
  daily limit for external recipients
  ([sending limits](https://learn.microsoft.com/defender-office-365/outbound-spam-sending-limits-troubleshoot)).
  Every notification mail counts. A network that sends more needs a mail server of its own, allowed
  to send for the domain by SPF and DKIM, and configured as SMTP.
- Graph sends a mail either as HTML or as text, so recipients get the HTML part only.
