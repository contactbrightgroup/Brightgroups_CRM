<?php
$divisions = ['Technology','AMC','SMM / Media & Digital','E-commerce & Commerce'];
$divisionLabels = array_combine($divisions,['Tech','AMC','Social Media Management','E-commerce & Commerce Operations']);
$catalog = [
 'Technology'=>['Custom software','CRM / ERP','Billing software','Local cloud','Application development','Business automation','Software integration','Product development','Product support','BPO / contact centre'],
 'AMC'=>['Desktop / laptop / printer / server sales','Repair & troubleshooting','Networking','CCTV','Endpoint protection','Server maintenance','Backup','Site visits'],
 'SMM / Media & Digital'=>['Brand development','Content production','Social media management','Long-form video editing','Short-form video editing','Meta Ads','Google Ads','Google Business Profile','Local SEO','Reputation management'],
 'E-commerce & Commerce'=>['E-commerce website','Marketplace onboarding','Catalogue & listings','Order operations','Inventory & transfers','Reselling']
];
return [
 'leads'=>['Leads','both','Company|division:@division|Owner:@users|Source|Contact name?|Email:email?|Phone?|Problem:text?|Budget:money?|Expected outcome:text?|Follow-up:date|Stage:New/Initial discussion/Assessment/Proposal/Confirmed/Lost|Prospected on:date|Website reference:url?'],
 'clients'=>['Clients','founder','Company|division:@division|Originating lead:@leads?|GSTIN?|Billing address:text|Relationship notes:text|Agreement reference?|Website:url?'],
 'contacts'=>['Contacts','both','Name|Client:@clients|Phone?|Email:email?|Role?'],
 'services'=>['Services & packages','founder','Package|division:@division|Service:@catalog|Price:money?|Deliverables:text|Brochure reference?|Case studies:text?|Requirements:text?|Agreement template:text?'],
 'opportunities'=>['Opportunities','founder','Opportunity|Lead:@leads|Requirement:text|Expected value:money|Probability:percent|Stage:Open/Won/Lost'],
 'assessments'=>['Technical assessments','technical','Assessment|Lead:@leads|Feasibility:Pending/Feasible/Needs review/Declined|Estimated cost:money|Effort and scope:text'],
 'activities'=>['Sales activities','both','Subject|Type:Referral or partner conversation/Qualified client meeting|Lead:@leads?|Occurred on:date|Notes:text?'],
 'quotes'=>['Quotations','founder','Quote number|Client:@clients|Lead:@leads?|division:@division|Scope:text|Timeline|Payment terms:text|Amount:money|GST:money|Valid until:date|Status:Draft/Sent/Accepted/Declined|Sent on:date?|Written approval reference?|Advance reference?|Issued on:date?|Seller address:text?|Seller GSTIN?|Notes:text?'],
 'projects'=>['Projects','founder','Project|Client:@clients|division:@division|Manager:@users|Quote:@quotes?|Budget:money|Deadline:date|Status:Planned/Executing/Ready for review/Delivered|Final approval reference?|Client sign-off reference?'],
 'reviews'=>['Technical verification','technical','Review|Project:@projects|Outcome:Pending/Passed/Changes needed|Report:text'],
 'milestones'=>['Milestones','founder','Milestone|Project:@projects|Owner:@users|Deadline:date|Status:Planned/Complete'],
 'tasks'=>['Tasks','technical','Task|Project:@projects|Owner:@users|Deadline:date|Priority:Low/Normal/High/Urgent|Status:Open/In progress/Blocked/Done|Notes:text?'],
 'tickets'=>['Service desk','technical','Issue|Client:@clients|Owner:@users|Priority:Low/Normal/High/Urgent|Level:L1/L2|Status:Open/In progress/Escalated/Resolved|Due on:date|Issue log:text|Resolution:text?'],
 'visits'=>['Site visits','technical','Visit|Client:@clients|Ticket:@tickets?|Contract:@contracts?|Date:date|Engineer:@users|Status:Scheduled/Completed|Vendor coordination:text?|Service report:text?'],
 'invoices'=>['Invoices','founder','Invoice number|Client:@clients|Project:@projects?|division:@division|Issued on:date|Due on:date|Taxable value:money|GST:money|External invoice reference?|Seller address:text?|Seller GSTIN?|Payment terms:text?|Notes:text?'],
 'payments'=>['Payments','founder','Payment reference|Invoice:@invoices|Amount:money|Date:date|Method:Cash/UPI/Bank transfer/Card/Other'],
 'expenses'=>['Expenses','founder','Expense|Project:@projects|Category|Amount:money|Date:date'],
 'contracts'=>['AMC & renewals','founder','Contract|Client:@clients|Owner:@users|Start date:date|Expiry date:date|Renewal reminder:date|Status:Active/Renewed/Expired|Terms:text'],
 'assets'=>['Client assets','technical','Asset|Client:@clients|Contract:@contracts?|Serial number?|Location|Service notes:text?'],
 'products'=>['Product catalogue','both','SKU|Product name|Client or supplier:@clients?|Listing channel:Direct/Amazon/Flipkart/Meesho/Other|Listing reference?|Price:money'],
 'stores'=>['Stores','both','Store|Location|Notes:text?'],
 'stock'=>['Stock movements','both','Reference|Product:@products|Type:Opening/Receipt/Dispatch/Transfer|From store:@stores?|To store:@stores?|Quantity:quantity|Date:date|Order:@orders?|Notes:text?'],
 'orders'=>['Commerce orders','both','Order reference|Client:@clients?|Product:@products|Channel:Direct/Amazon/Flipkart/Meesho/Other|Quantity:quantity|Order date:date|Total:money|Status:New/Packed/Shipped/Completed/Returned/Cancelled'],
 'targets'=>['Monthly targets','founder','Target|Month:month|Metric:Technology/AMC/SMM%2FMedia/E-commerce/Referrals/Meetings/Proposals|Goal:quantity'],
];
