=== Liti Booking Lite – szállásfoglaló rendszer ===
Contributors: litauszkiadam
Tags: booking, accommodation, vacation rental, booking calendar, ical
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Direct booking system for Hungarian guesthouses and apartments, with tourist tax, calendar sync and a fully Hungarian interface.

== Description ==

Liti Booking Lite is a booking system built for accommodation providers in Hungary: apartments, guesthouses, holiday homes and small hotels. The plugin interface, the booking form and the guest e-mails are in Hungarian, and it follows Hungarian practice: prices in forints, the local tourist tax (idegenforgalmi adó), Hungarian name order, billing details with tax number, and formal guest e-mails.

Guests search for free dates on your website, pick a room and send the booking in a few minutes. No commission, the booking comes straight to you.

= Booking on your website =

* Search, offers and booking form on one page, easy to use on mobile
* Real availability with protection against double bookings
* Several identical rooms or apartments under one listing (for example four identical double rooms)
* Availability calendar for your pages (`[liti_foglalasi_naptar]`)
* Extra services: breakfast, pets, extra bed, late checkout

= Built for Hungarian accommodation =

* Family name and given name in separate fields, in Hungarian order
* Billing details: name and address, and for company invoices the company name and Hungarian tax number (format checked)
* Payment method chosen by the guest: bank transfer, cash or card on site, SZÉP card
* Booking terms and privacy notice accepted with links, the time of acceptance is stored with the booking
* Tourist tax (idegenforgalmi adó): fixed amount or percentage, age based exemption, monthly report as CSV
* Hungarian public holidays
* Formal Hungarian guest e-mails that you can edit freely

= Pricing =

* Base price, seasonal prices, weekend price, minimum stay
* Price per unit or per person, child prices by age
* Cleaning fee, long stay discount, coupons
* Deposit: percentage, fixed amount or the first night

= Calendar sync =

* Two-way iCal sync with Szallas.hu, Booking.com and Airbnb
* External bookings are refreshed every hour and block the dates on your website

= Management =

* Booking calendar, quick booking with one click, closed periods
* Booking details: status, payments, moving a booking to other dates or another room
* Guest list with regular guest and blacklist flags
* Guest portal: the guest sees the booking and the payment details on a private link
* Reports: revenue, occupancy, arrivals and departures
* Setup wizard: your accommodation is bookable in seven steps

= Liti Booking Pro add-ons =

Liti Booking Lite is complete on its own and works without a licence key. Online card payment (SimplePay, Barion), automatic invoicing (Számlázz.hu, Billingo) and SMS notifications will be available as separate add-ons from liti.hu.

= What the plugin does not replace =

Reporting to NTAK and recording guest data in the VIZA system require certified property management software. Liti Booking Lite handles direct bookings and does not replace these obligations.

= Privacy and external services =

All data is stored in your own WordPress database. The plugin sends no data to outside services. The only outgoing requests are the iCal calendar addresses that you enter yourself (for example from Szallas.hu, Booking.com or Airbnb), which the plugin downloads every hour to read the booked dates. These requests go only to the addresses you entered, and you can remove them at any time.

== Installation ==

1. Install and activate the plugin.
2. The setup wizard starts automatically. Enter your accommodation, the first room or apartment, the prices and the tourist tax.
3. At the end the wizard creates a "Foglalás" page with the booking form. You can also place the `[liti_foglalas]` shortcode on any page.
4. On the settings page choose the pages of your booking terms and privacy notice, and the payment methods.
5. On the room page add the iCal address of your Szallas.hu, Booking.com or Airbnb calendar, and copy the Liti Booking export address into their system.

== Frequently Asked Questions ==

= Does it need WooCommerce? =

No. Liti Booking Lite works on its own, without WooCommerce.

= How much does it cost? =

The plugin is free, with no limit on accommodations, rooms or bookings. Only online payment, automatic invoicing and SMS notifications will come as paid add-ons.

= How do I avoid double bookings with Szallas.hu and Booking.com? =

Connect the calendars with iCal in both directions. The plugin refreshes external bookings every hour and publishes its own bookings on an export address that Szallas.hu and Booking.com read regularly.

= How is the tourist tax calculated? =

Per person per night with a fixed amount, or as a percentage of the accommodation fee, with an exemption below the age you set. Enter the amount according to your municipality's decree. A monthly CSV report is available on the reports page.

= Does it accept SZÉP cards? =

The SZÉP card appears as a payment method on the booking form, payment happens on site or the way you arrange it. Online SZÉP card payment will come as a Pro add-on.

= Is the plugin available in English? =

The interface is written in Hungarian, because the plugin is made for the Hungarian accommodation market.

= Will there be any advertising on my website? =

No. A small "Foglalási rendszer: Liti Booking" link appears under the booking form only if you switch it on in the settings.

== Screenshots ==

1. The guest picks the dates and sees the available units with the full price.
2. The booking form: guest details, billing data, payment method and the price breakdown with tourist tax.
3. The booking calendar in the admin. Click an empty day to add a booking by hand.
4. A single booking: status, price breakdown, payments and history.
5. The dashboard: arrivals, departures, bookings waiting for confirmation and monthly revenue.
6. The guest portal, where the guest sees the booking and can cancel it.

== Changelog ==

= 1.0.0 =
* First release on WordPress.org.
