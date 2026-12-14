<?php
/**
 * Legal pages: English templates.
 *
 * Same structure and shortcodes as the Romanian templates in inc/legal-content.php
 * (blocks separated by a blank line; "## " = heading; "- " = list item).
 * These are general starting texts for an online shop in Romania and must be reviewed by a lawyer.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

return array(

	'termeni-si-conditii' => array(
		'Terms and conditions',
		<<<'TXT'
These terms and conditions apply to all orders placed on [techstore_firma camp="site"]. By placing an order, you confirm that you have read them and agree to them.

## 1. Who we are

- Company name: [techstore_firma camp="name"]
- Tax ID (CUI): [techstore_firma camp="cui"]
- Trade Register no.: [techstore_firma camp="reg"]
- Registered office: [techstore_firma camp="address"]
- Phone: [techstore_firma camp="phone"]
- Email: [techstore_firma camp="email"]
- Opening hours: [techstore_firma camp="hours"]

The seller of the products and the issuer of the invoice is [techstore_firma camp="name"], Tax ID [techstore_firma camp="cui"]. The contract of sale is concluded between you and [techstore_firma camp="name"].

## 2. Our role in the sale

We act as a merchant (direct seller): we sell the products in our own name and on our own account, we issue the invoice and we are responsible to you for the order, delivery, returns and warranty. We are not a marketplace, intermediary, agent or distributor selling on behalf of other companies.

For products marked "Supplier stock", our partner distributors deliver the products to us or may ship them directly to you, on our behalf. In this case too, we remain the seller and we issue the invoice.

## 3. The products

We sell PC components, peripherals and IT products, from our own stock or from the stock of our partners (authorised distributors). On each product page we show availability: "In stock" (the product is in our warehouse) or "Supplier stock" (the product is shipped by our partners, with a longer delivery time shown on the page).

Images and descriptions are for information only and come largely from manufacturers and distributors. Minor differences in packaging or appearance may occur, without any effect on functionality. Technical specifications may be changed by the manufacturer without prior notice.

## 4. Ordering and conclusion of the contract

The order is placed online, through the shopping cart. After placing it you receive an email confirming that the order has been registered. The contract is considered concluded when we confirm availability and ship the products.

We reserve the right to cancel an order, informing you and refunding all amounts paid in full, if the product is no longer available from the supplier, the displayed price is obviously wrong (for example because of a technical error) or the order details are incomplete or incorrect.

## 5. Cancelling an order

You can cancel an order free of charge until it is handed over to the courier, by writing to us at [techstore_firma camp="email"] or calling [techstore_firma camp="phone"]. After shipping, use the right of withdrawal (section 8). The cases, deadlines and refund method are described in the [techstore_link slug="politica-de-anulare" text="Order cancellation policy"].

## 6. Prices and payment

Prices are displayed in lei (RON) and include VAT. The shipping cost is shown separately, before the order is completed. The available payment methods are described on the page [techstore_link slug="livrare-si-plata" text="Delivery and payment"]. Card payments are processed by [techstore_procesator], with 3-D Secure authentication; we do not see or store your card details. The invoice is issued electronically and sent by email.

## 7. Delivery

Delivery times and costs are detailed on the page [techstore_link slug="livrare-si-plata" text="Delivery and payment"]. The exact delivery time for each product is shown on its product page.

## 8. Right of withdrawal (returns)

Consumers (individuals) have the right to withdraw from the contract within 14 calendar days of receiving the product, without giving any reason, in accordance with Government Emergency Ordinance no. 34/2014. You can withdraw online, directly on the website, on the page [techstore_link slug="retragere-din-contract" text="Withdrawal from the contract"] (the "Withdraw from the contract here" button), or by any unequivocal statement sent to [techstore_firma camp="return_email"]. The procedure is described in the [techstore_link slug="politica-de-retur" text="Returns policy"].

## 9. Warranty

The products benefit from the legal guarantee of conformity and, where applicable, from the manufacturer's commercial warranty. Details on the page [techstore_link slug="garantie" text="Warranty"].

## 10. Configurations and compatibility

The configurator on the website automatically checks the compatibility of the main components (socket, memory type, motherboard form factor, power supply wattage), based on the technical data available. The check is meant as an aid. For complex configurations we recommend contacting us before ordering, and we will check your component list free of charge.

## 11. Liability

We are not liable for delays or for our inability to fulfil our obligations due to force majeure or to third parties (for example the courier), within the limits allowed by law. We are not liable for the loss of data on customers' devices. We recommend making backups before any intervention or upgrade.

## 12. Personal data

We process personal data in accordance with Regulation (EU) 2016/679 (GDPR). Details in the [techstore_link slug="politica-de-confidentialitate" text="Privacy policy"], in the [techstore_link slug="politica-gdpr" text="GDPR policy"] (your rights and how to exercise them) and in the [techstore_link slug="politica-de-cookies" text="Cookie policy"].

## 13. Complaints

For any problem, please contact us first at [techstore_firma camp="email"] or at [techstore_firma camp="phone"]. We reply within 30 days at the most, usually much faster.

If we cannot reach a solution, you may contact the National Authority for Consumer Protection (ANPC), including through the Alternative Dispute Resolution (SAL) procedure, on the platform https://reclamatiisal.anpc.ro (details: https://anpc.ro/sal/).

## 14. Governing law

These terms are governed by Romanian law. Any disputes are settled amicably or, failing that, by the competent courts of Romania.

Last updated: [techstore_data].
TXT
	),

	'politica-de-confidentialitate' => array(
		'Privacy policy',
		<<<'TXT'
This policy explains what personal data we collect, why we collect it, how long we keep it and what rights you have, in accordance with Regulation (EU) 2016/679 (GDPR). How to exercise your rights is explained in the [techstore_link slug="politica-gdpr" text="GDPR policy"].

## 1. The data controller

[techstore_firma camp="name"], Tax ID (CUI) [techstore_firma camp="cui"], with registered office at [techstore_firma camp="address"]. For any question about personal data you can write to us at [techstore_firma camp="email"].

## 2. What data we collect

- Identification and contact data: first name, last name, phone, email.
- Delivery and billing address. For legal entities: company name and tax ID.
- Order data: products, values, history.
- Technical data: IP address, browser type, pages visited (through cookies, only with your consent for those that are not strictly necessary).
- Messages sent by email, contact form or WhatsApp.

We do not collect or store bank card data. Card payments are processed directly by [techstore_procesator].

## 3. Why we use the data and on what legal basis

- Processing and delivering orders (performance of the contract).
- Issuing invoices and keeping accounting records (legal obligation).
- Handling returns, warranties and complaints (performance of the contract and legal obligation).
- Answering questions and giving technical advice (legitimate interest or, where applicable, pre-contractual measures).
- Preventing fraud and securing the website (legitimate interest).
- Newsletter and offers, only if you have subscribed (consent, which you can withdraw at any time).
- Statistics and advertising through cookies, only with your consent (consent).

## 4. Who we share the data with

We share only the data that is strictly necessary, with:

- courier companies, for delivery;
- partner distributors and suppliers, for products shipped directly from their stock (delivery name, address and phone);
- the card payment processor ([techstore_procesator]), for online payments;
- providers of invoicing, accounting, web hosting and email services;
- public authorities, when the law requires us to.

We do not sell your data. If some service providers process data outside the European Economic Area, we make sure that the safeguards required by the GDPR are in place.

## 5. How long we keep the data

- Accounting documents (invoices): 5 years from the end of the financial year, in accordance with the accounting law.
- Order, return and warranty data: for the duration of the warranty and of the legal limitation periods.
- Customer account: until you ask for it to be deleted.
- Newsletter: until you unsubscribe.
- Messages sent through the contact form: 12 months at most, then they are deleted automatically.
- Cookies: as set out in the [techstore_link slug="politica-de-cookies" text="Cookie policy"].

## 6. Your rights

You have the right of access, rectification, erasure ("right to be forgotten"), restriction of processing, data portability, objection and withdrawal of consent. You can write to us at [techstore_firma camp="email"] and we will reply within one month at the most.

You have the right to lodge a complaint with the National Supervisory Authority for Personal Data Processing (ANSPDCP), www.dataprotection.ro.

## 7. Security

We use an encrypted connection (HTTPS), restricted access to data and trusted providers. However, no system is completely secure, so we recommend using a unique password for your customer account.

## 8. Changes

We may update this policy. The current version is always published on this page.

Last updated: [techstore_data].
TXT
	),

	'politica-gdpr' => array(
		'GDPR policy',
		<<<'TXT'
This page explains briefly how we comply with Regulation (EU) 2016/679 on data protection (GDPR), what rights you have and how you can exercise them. What data we collect, why and how long we keep it is described in detail in the [techstore_link slug="politica-de-confidentialitate" text="Privacy policy"], and cookies in the [techstore_link slug="politica-de-cookies" text="Cookie policy"].

## 1. The data controller

[techstore_firma camp="name"], Tax ID [techstore_firma camp="cui"], [techstore_firma camp="address"]. For any question or request about personal data: [techstore_firma camp="email"], phone [techstore_firma camp="phone"].

## 2. The principles we follow

- Lawfulness and transparency: we process data only on a legal basis and we tell you what we do with it.
- Purpose limitation: we use the data only for the purposes for which we collected it.
- Data minimisation: we ask only for the data we need (for example for delivery and invoicing).
- Accuracy: we correct wrong data as soon as we find out.
- Storage limitation: we keep the data only as long as needed or as required by law.
- Integrity and confidentiality: we protect the data against unauthorised access and loss.

## 3. Your rights

- Right of access (art. 15): find out what data we hold about you and receive a copy.
- Right to rectification (art. 16): we correct inaccurate or incomplete data.
- Right to erasure (art. 17): we delete the data when it is no longer needed, except data we must keep by law (for example invoices).
- Right to restriction of processing (art. 18).
- Right to data portability (art. 20): receive the data in a commonly used electronic format.
- Right to object (art. 21), including to direct marketing, at any time.
- Right to withdraw your consent (art. 7), without affecting processing carried out before.
- Right not to be subject to a decision based solely on automated processing (art. 22). We do not take such decisions.

## 4. How to exercise your rights

Send a request to [techstore_firma camp="email"] (preferably with the subject "GDPR request") or through the [techstore_link slug="contact" text="contact form"]. We may ask for additional information to confirm your identity. We reply free of charge, within one month at most; in complex cases the deadline may be extended by two more months, and we will let you know. You can change the data in your customer account yourself at any time, in My account.

## 5. Data security

The website uses an encrypted connection (HTTPS). Access to data is limited to the people who need it, and card details never reach us (card payments are processed by [techstore_procesator]). If a personal data breach occurs, we notify the supervisory authority within 72 hours at most and we inform you directly if there is a high risk to your rights.

## 6. Recipients and transfers

We share data only with the partners we need (couriers, the payment processor, IT and accounting service providers), listed in the [techstore_link slug="politica-de-confidentialitate" text="Privacy policy"]. If a provider processes data outside the European Economic Area, we make sure the safeguards required by the GDPR are in place.

## 7. Complaints

If you believe your rights have been infringed, please write to us first so that we can fix it. You always have the right to lodge a complaint with the National Supervisory Authority for Personal Data Processing (ANSPDCP), B-dul G-ral. Gheorghe Magheru nr. 28-30, sector 1, Bucharest, www.dataprotection.ro.

Last updated: [techstore_data].
TXT
	),

	'politica-de-retur' => array(
		'Returns policy',
		<<<'TXT'
If you have changed your mind or the product is not what you expected, you can return it within 14 calendar days of receiving it, without giving any reason, in accordance with Government Emergency Ordinance no. 34/2014. The right applies to individuals (consumers).

## How to return a product

- Let us know within 14 days of receiving the parcel. The easiest way: online, on the page [techstore_link slug="retragere-din-contract" text="Withdrawal from the contract"], with the "Withdraw from the contract here" button; you immediately receive an acknowledgement of receipt by email. You can also write to us at [techstore_firma camp="return_email"] or call [techstore_firma camp="phone"], stating the order number and the product being returned.
- Send the product within 14 days at most of notifying us, to the address: [techstore_firma camp="return_address"].
- The product must be complete (accessories, manuals, cables), preferably in its original packaging, well protected for transport.

## Costs and refund

The cost of return shipping is borne by the customer, unless otherwise stated in the offer. We refund the price of the product and the cost of the initial standard delivery within 14 days at most of the date on which you informed us of the withdrawal. We may postpone the refund until we receive the product or until you send us proof that you have sent it. The refund is made using the same payment method, unless we agree otherwise.

You are liable only for any diminished value of the product resulting from handling beyond what is necessary to establish its nature, characteristics and functioning (for example signs of installation, scratches, missing parts).

## Exceptions

Under Article 16 of Government Emergency Ordinance no. 34/2014, the right of withdrawal does not apply, among other things, to:

- products made to the customer's specifications or clearly personalised (for example systems assembled and configured on request);
- software, licences or games delivered sealed and unsealed after delivery;
- digital content delivered online, if supply began with the customer's express consent.

## Defective products

If the product arrived defective or damaged, let us know as soon as possible. This is not an ordinary return but a warranty case, and the costs are borne by us. Details on the page [techstore_link slug="garantie" text="Warranty"].

## Withdrawal form (optional)

The model below (annex to Government Emergency Ordinance no. 34/2014) can be sent by email or by post. It is not mandatory: the online form on the page [techstore_link slug="retragere-din-contract" text="Withdrawal from the contract"] has the same effect.

To [techstore_firma camp="name"], [techstore_firma camp="return_address"], [techstore_firma camp="return_email"]:

I hereby notify you of my withdrawal from the contract of sale of the following products: ………… Ordered on ………… / received on ………… Consumer's name: ………… Consumer's address: ………… Date: ………… Signature (only if the form is sent on paper).
TXT
	),

	'retragere-din-contract' => array(
		'Withdrawal from the contract',
		<<<'TXT'
In accordance with Government Emergency Ordinance no. 34/2014 (art. 11¹), you can withdraw online, directly from here, from the contract concluded on [techstore_firma camp="site"], within 14 calendar days of receiving the products, without giving any reason. Press "Withdraw from the contract here", fill in your details and press "Confirm withdrawal". You immediately receive an acknowledgement of receipt by email, with the content of the statement, the date and the time.

[techstore_retragere]

## What happens next

- We contact you with the return instructions.
- Send the products within 14 days at most of the statement, to the address: [techstore_firma camp="return_address"].
- We refund the amounts paid, including the standard initial delivery cost, within 14 days at most of receiving the statement. We may withhold the refund until we receive the products or proof that they have been sent.

The withdrawal period is met if you send the statement before it expires. You can also withdraw by any other unequivocal statement sent to [techstore_firma camp="return_email"]. Costs, exceptions and details: [techstore_link slug="politica-de-retur" text="Returns policy"].
TXT
	),

	'politica-de-anulare' => array(
		'Order cancellation policy',
		<<<'TXT'
This policy explains how an order placed on [techstore_firma camp="site"] can be cancelled and how the amounts paid are refunded.

## Cancellation by the customer, before shipping

- You can cancel any order free of charge until it is handed over to the courier.
- Write to us at [techstore_firma camp="return_email"] or call [techstore_firma camp="phone"], with the order number. We confirm the cancellation by email.
- Systems assembled and configured on request can be cancelled free of charge until assembly starts. After that, we contact you to find a solution together.

## After shipping

If the order has already been handed over to the courier, we can no longer stop it. You can exercise your right of withdrawal within 14 days of receipt, online, on the page [techstore_link slug="retragere-din-contract" text="Withdrawal from the contract"], in accordance with the [techstore_link slug="politica-de-retur" text="Returns policy"].

## Cancellation by us

We may cancel an order, informing you and refunding all amounts paid in full, if:

- the product is no longer available, neither from us nor from the supplier;
- the displayed price is obviously wrong (for example because of a technical error);
- the order details are incomplete, incorrect or cannot be confirmed;
- the online payment was declined or was not confirmed.

## Unpaid orders

An order whose online payment has not been completed stays pending payment and may be cancelled automatically if the payment is not confirmed. No amount is charged.

## Refunds

- Card payment: we refund the full amount, to the same card, through [techstore_procesator], within 14 days at most of the cancellation. The date the amount appears in your account depends on the bank that issued the card.
- Bank transfer: we refund to the account the payment was made from, within 14 days at most.
- Cash on delivery: if you have not paid anything, there is nothing to refund.

Questions: [techstore_firma camp="return_email"], [techstore_firma camp="phone"]. Opening hours: [techstore_firma camp="hours"].
TXT
	),

	'livrare-si-plata' => array(
		'Delivery and payment',
		<<<'TXT'
## Delivery

We deliver by express courier throughout Romania. The shipping cost is calculated automatically in the cart, before the order is completed. [techstore_prag_livrare]

## Delivery times

- "In stock" products (our warehouse): usually 24–48 working hours from order confirmation.
- "Supplier stock" products: usually 2–5 working days, depending on the partner.
- The exact time is shown on each product page. If an order contains products with different delivery times, we will contact you to agree whether you want them delivered together or separately.

Orders placed on weekends or on public holidays are processed on the next working day.

## When you receive the parcel

Check the parcel in the courier's presence. If the packaging is damaged, ask for a damage report to be drawn up and let us know the same day, with photos, so that we can sort it out quickly.

## Payment methods

- Online bank card (Visa, Mastercard), through [techstore_procesator], with 3-D Secure authentication. We do not see or store your card details.
- Cash on delivery, to the courier (cash or card, if the courier offers it).
- Payment order (bank transfer), based on the proforma invoice, useful for companies.
- Instalment payment, if the option is shown at checkout.

## Invoice

The invoice is issued electronically (including through the national e-Invoice system, where mandatory) and sent by email. You can also find it in your customer account.

Opening hours: [techstore_firma camp="hours"]. Questions: [techstore_firma camp="phone"], [techstore_firma camp="email"].
TXT
	),

	'garantie' => array(
		'Warranty',
		<<<'TXT'
All products sold are new and come with an invoice, which also serves as a warranty certificate if the manufacturer does not provide a separate certificate.

## Legal guarantee of conformity (individuals)

Under Government Emergency Ordinance no. 140/2021, we are liable for any lack of conformity that appears within 2 years of delivery of the product. If the product is not in conformity, you have the right to have it brought into conformity (by repair or replacement), free of charge, within a reasonable period of no more than 15 calendar days from the moment you informed us, except in justified cases (for example an authorised service centre of the manufacturer). In certain situations provided for by law, you can ask for a price reduction or for the contract to be terminated.

## Warranty for companies (legal entities)

Products bought by legal entities benefit from the commercial warranty offered by the manufacturer or distributor, usually 12 months, unless otherwise specified on the product page or on the invoice.

## How to send a product under warranty

- Write to us at [techstore_firma camp="email"] with the order number, the product and a description of the problem (photos or video, if possible).
- We send you the shipping instructions. For products under warranty, transport is free of charge for individuals.
- The product is checked by us or by the authorised service centre. We keep you informed of the status and let you know the result.

## What the warranty does not cover

- Defects caused by improper use, mechanical shock, liquids, power surges or incorrect installation.
- Unauthorised interventions, modifications (for example unofficial firmware or extreme overclocking, where the manufacturer excludes this) and damaged warranty seals.
- Normal wear of consumables.
- Data stored on the product. Make backups before sending a product for service.

"Supplier stock" products have the same warranty. We deal with the distributor ourselves, and you have a single point of contact.
TXT
	),

	'politica-de-cookies' => array(
		'Cookie policy',
		<<<'TXT'
This page explains what cookies are, how we use them on [techstore_firma camp="site"] and how you can control them.

## What cookies are

Cookies are small text files saved by your browser on your device. They help the website work (for example to remember the products in your cart) and, with your consent, help us understand how the website is used.

## What types we use

- Strictly necessary: shopping cart, login, security, cookie preference. They cannot be turned off, because the website would not work without them.
- Preferences: they remember choices such as compared products or the wish list.
- Statistics: they show us, anonymously or in aggregate, which pages are visited (for example Google Analytics). Only with your consent.
- Marketing: they allow relevant ads to be displayed (for example Google Ads, Meta). Only with your consent.

## Cookie list

[techstore_cookie_list]

## How to control your consent

On your first visit we ask for your consent through the cookie banner. You can change your choice at any time using the cookie settings button shown on the website. You can also delete or block cookies in your browser settings, but some functions (for example the cart) may stop working.

## Contact

For questions about cookies and personal data: [techstore_firma camp="email"]. You will find details about how data is processed in the [techstore_link slug="politica-de-confidentialitate" text="Privacy policy"].

Last updated: [techstore_data].
TXT
	),

	'despre-noi' => array(
		'About us',
		<<<'TXT'
We are a team passionate about hardware, with experience in repair services and in building systems for gaming, office and workstation use.

## What we do

- We sell PC components, peripherals and ready-built systems.
- We check component compatibility free of charge before delivery.
- We assemble and test systems on request.
- We offer technical advice before and after purchase.

## Why buy from us

New products, with invoice and warranty. Delivery times clearly shown for every product. A single point of contact for the warranty, even for products delivered by our partners. And people who know their stuff, on the phone: [techstore_firma camp="phone"].

[techstore_firma camp="name"] · Tax ID (CUI) [techstore_firma camp="cui"] · [techstore_firma camp="address"]
TXT
	),

);
