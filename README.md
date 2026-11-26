# Bright Group CRM

A local PHP + SQLite application for Technology, AMC, SMM / Media & Digital, and E-commerce & Commerce. It runs offline with no external scripts or cloud account. Zoho CRM Plus and Salesforce Sales Cloud informed the module navigation and lead pipeline.

## Start on Windows

1. Extract the archive to a local folder. Use a maintained PHP release with PDO SQLite and mbstring enabled. The launcher checks PATH and then `C:\xampp\php\php.exe`.
2. From the extracted folder run `powershell -NoProfile -File .\Start-CRM.ps1 -LocalOnly`. Open [http://127.0.0.1:8188/](http://127.0.0.1:8188/) and create the Founder and Co-founder accounts using two distinct emails and passwords.
3. For a private Wi-Fi trial, stop the local listener and run `powershell -NoProfile -File .\Start-CRM.ps1`. Use `ipconfig` on the host to find the Wi-Fi adapter's IPv4 address. The second PC opens `http://HOST-IP:8188/`. Keep the host awake and allow inbound TCP 8188 for the private network only if Windows Firewall blocks the connection. Guest Wi-Fi client isolation can prevent the connection.

The launcher uses PHP's development server for evaluation. For routine business use, configure Apache or IIS with the **public** directory as its document root, keep **data** outside the web root, use HTTPS with a certificate both PCs trust, and restrict access to the private network. HTTP does not encrypt login or CRM data over Wi-Fi. Avoid router port forwarding. Set `BRIGHT_CRM_DATA` to a host-local, non-synced directory if the application sits in OneDrive. Both PCs should always use the same host database through their browsers.

Stop the server before copying the data folder for a backup. To restore, stop the server and restore a verified copy to the same configured directory. The application ZIP contains source only.

## Daily workflow

- **Founder** creates leads and assigns owners, handles commercial proposals and quotations, creates projects, records final approval and client sign-off, and manages invoice, collection and project-cost records.
- **Co-founder** sees all leads and can update stage and follow-up. The Co-founder records technical assessments and estimates, assigns tasks, handles L1/L2 tickets, records site visits and service reports, logs assets, and verifies delivery. Both roles can see core sales and delivery status. Project expenses and profitability are Founder-only.
- Create linked records in workflow order. Enter written approval to accept a quote. If a project links to a quote, use an accepted quote for the same client and division. Delivery needs a passed technical verification and both approval references.
- Record invoice and payments locally to calculate outstanding balances. Use the external invoice reference for an invoice issued through your billing system. GST amounts are entered manually.
- For stock, record opening quantity or receipts into a store before dispatching or transferring it. Record marketplace orders manually alongside the related dispatch. The stock screen summarizes the transaction ledger.
- Monthly targets default to Technology 100, SMM 100, E-commerce 50 and AMC 50. The AMC goal uses the supplied Business & Technology slot because the spoken brief specified AMC as the fourth division. The Founder can override any target for any month. Sales activities and proposal sent dates feed the dashboard.
- The service directory lists the services from the brief. Use Services & packages to register offers, delivery scope, brochure and case-study references, requirement notes and agreements. Reputation management covers monitoring, customer responses and legitimate report handling.
- Website enquiries can be copied into Leads using the field mapping in Website enquiries. The offline CRM has no public endpoint or live Zoho, Salesforce, marketplace, or billing integration.

Renewal reminders appear on the dashboard. They require an open CRM session to view and do not send notifications. Records and audit history stay on the host.

## Import leads and create billing documents

- Founder: go to **Leads > Import leads**. Use a UTF-8 CSV or the first worksheet of an Excel XLSX workbook. Start with the CSV template. Enter Company and Division or choose a default division. Use YYYY-MM-DD for dates entered as text. Missing prospect and follow-up dates default to today. Upload up to 5,000 data rows and 2 MB. Excel import requires the PHP zip and DOM extensions. Duplicates matching company, division, contact name, email and phone are skipped. A file with invalid rows is rejected before saving.
- In **Invoices** or **Quotations**, create a record, select a client and enter items, quantities, rates and GST rates. Line items calculate the taxable amount and GST when saved. Existing records with manually entered totals remain supported. Open the saved record and choose **Print / Save as PDF**. Invoice balances reflect recorded payments. Generated documents show the entered seller information and aggregate GST.
