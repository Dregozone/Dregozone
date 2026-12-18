<div>
    <x-aurora.page-header path="~/legal/privacy" eyebrow="cat policy.md" width="max-w-4xl" description="How your information is collected, used and protected on this site.">
        <x-slot:title>Privacy Policy</x-slot:title>
        <p class="font-mono text-xs text-dim">Last updated: {{ date('F j, Y') }}</p>
    </x-aurora.page-header>

    <div class="px-6 py-14 lg:py-20">
        <div class="aurora-prose mx-auto max-w-3xl">

            <p class="text-lg text-ink">
                This Privacy Policy explains how Anders Learmonth (<strong>"I", "me", or "my"</strong>) collects,
                uses, and protects information that you provide when using this website
                (<strong>dregozone.com</strong>). I am committed to ensuring that your privacy is protected and
                that this website complies with the UK General Data Protection Regulation (UK GDPR) and the Data
                Protection Act 2018.
            </p>

            <hr>

            <h2>1. Who is the Data Controller?</h2>
            <p>
                The data controller responsible for your personal information on this website is:
            </p>
            <address class="aurora-glass rounded-xl p-6 text-base">
                <strong>Anders Learmonth</strong><br>
                Founder, Glacial Studio<br>
                Email: <a href="{{ route('contact') }}">Contact via website</a>
            </address>

            <hr>

            <h2>2. What Personal Data I Collect</h2>
            <p>I collect the following categories of personal data:</p>

            <h3>a) Newsletter Subscriptions</h3>
            <ul>
                <li><strong>Email address</strong> — used to send you occasional blog updates and newsletters.</li>
                <li><strong>Name</strong> (optional) — used to personalise newsletter emails.</li>
                <li><strong>Subscription date</strong> — recorded for administrative purposes.</li>
                <li><strong>Confirmation date</strong> — when you clicked the link in the confirmation email, as the record of your consent.</li>
                <li><strong>A one-way hash of your IP address</strong> at sign-up — kept as part of the consent record. The IP address itself is not stored.</li>
            </ul>
            <p>
                Your email address is collected with your explicit consent when you complete the newsletter sign-up
                form. Sign-up is <strong>double opt-in</strong>: I email you a link to confirm the address is yours, and you
                are only added to the list once you click it. If you don't confirm within 7 days, the link expires and
                nothing is sent. Signed-in users whose email address is already verified are confirmed straight away.
                {{ config('newsletter.frequency') }} You can withdraw consent and unsubscribe at any time (see Section 6).
            </p>

            <h3>b) Contact Form Submissions</h3>
            <p>When you submit a message via the contact form, I collect:</p>
            <ul>
                <li><strong>Name</strong></li>
                <li><strong>Email address</strong></li>
                <li><strong>Subject and message content</strong></li>
                <li><strong>Enquiry type</strong> (e.g. general, work request, partnership)</li>
                <li><strong>Additional project details</strong> where provided (e.g. budget, timeline, company name)</li>
            </ul>
            <p>
                This information is processed to respond to your enquiry. It is stored securely on the website server
                and accessible only to me.
            </p>

            <p>
                The personal data described above may also be included in operational database backups created for
                disaster recovery, service continuity, and restoration of the website after an incident.
            </p>

            <h3>c) Technical / Usage Data</h3>
            <ul>
                <li><strong>Blog post view counts</strong> — individual page views are counted anonymously to understand which content is most popular. No personally identifiable information is stored alongside view counts.</li>
            </ul>
            @if ($analyticsEnabled)
                <ul>
                    <li><strong>Website analytics</strong> — I use <a href="https://www.cloudflare.com/web-analytics/" rel="noopener">Cloudflare Web Analytics</a> to see which pages are visited and which sites visitors arrive from. When a public page loads, a small script sends Cloudflare the page address, the referring site, your browser and device type, your approximate country, and page load timings. It sets <strong>no cookies</strong>, does not use local storage, and does not fingerprint or follow you across sites. Your IP address is used by Cloudflare only to deliver the request and work out the country; it is not stored with the analytics. It never runs on the admin, sign-in or account settings pages.</li>
                </ul>
                <p>I do <strong>not</strong> use advertising networks or tracking pixels.</p>
            @else
                <p>I do <strong>not</strong> currently use third-party analytics, advertising networks, or tracking pixels.</p>
            @endif

            <hr>

            <h2>3. Legal Basis for Processing</h2>
            <table>
                <thead>
                    <tr>
                        <th>Purpose</th>
                        <th>Legal Basis (UK GDPR)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Sending newsletter emails</td>
                        <td>Consent (Art. 6(1)(a))</td>
                    </tr>
                    <tr>
                        <td>Responding to contact enquiries</td>
                        <td>Legitimate interests (Art. 6(1)(f))</td>
                    </tr>
                    <tr>
                        <td>Anonymous page view counting</td>
                        <td>Legitimate interests (Art. 6(1)(f))</td>
                    </tr>
                    @if ($analyticsEnabled)
                        <tr>
                            <td>Cookieless website analytics (Cloudflare Web Analytics)</td>
                            <td>Legitimate interests (Art. 6(1)(f))</td>
                        </tr>
                    @endif
                    <tr>
                        <td>Maintaining operational backups and restoring the website after an incident</td>
                        <td>Legitimate interests (Art. 6(1)(f))</td>
                    </tr>
                </tbody>
            </table>

            <hr>

            <h2>4. How Long I Keep Your Data</h2>
            <ul>
                <li><strong>Newsletter subscribers</strong> — your email address is retained while your subscription is active. If you unsubscribe, your record is marked inactive and will be deleted within 30 days of a deletion request.</li>
                <li><strong>Contact messages</strong> — kept for up to 2 years from receipt, or until the enquiry is fully resolved and no longer required.</li>
                <li><strong>Operational database backups</strong> — retained on a rolling schedule for disaster recovery purposes: all backups are kept for 7 days, daily backups for 16 days, weekly backups for 8 weeks, monthly backups for 4 months, and yearly backups for up to 2 years. Older backups may be deleted sooner where storage limits require cleanup.</li>
            </ul>

            <hr>

            <h2>5. Cookies</h2>
            <p>
                This website uses a small number of cookies that are essential for it to function correctly. These
                include a session cookie used by the Laravel framework for security (CSRF protection) and to maintain
                your login state if you have an account.
            </p>
            <p>
                When you visit the site for the first time, a cookie consent banner is displayed. Dismissing this
                banner stores a preference in your browser's local storage so the banner does not appear again during
                that session.
            </p>
            <p><strong>I do not use advertising, profiling, or third-party tracking cookies.</strong></p>

            <table>
                <thead>
                    <tr>
                        <th>Cookie</th>
                        <th>Purpose</th>
                        <th>Type</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>XSRF-TOKEN</code></td>
                        <td>Security — prevents cross-site request forgery attacks</td>
                        <td>Essential</td>
                    </tr>
                    <tr>
                        <td><code>laravel_session</code></td>
                        <td>Maintains your login session</td>
                        <td>Essential</td>
                    </tr>
                    <tr>
                        <td><code>cookie_consent</code> (localStorage)</td>
                        <td>Remembers that you have acknowledged the cookie notice</td>
                        <td>Functional</td>
                    </tr>
                </tbody>
            </table>

            <hr>

            <h2>6. Your Rights Under UK GDPR</h2>
            <p>You have the following rights regarding your personal data:</p>
            <ul>
                <li><strong>Right of access</strong> — you can request a copy of the personal data I hold about you.</li>
                <li><strong>Right to rectification</strong> — you can request that inaccurate data be corrected.</li>
                <li><strong>Right to erasure ("right to be forgotten")</strong> — you can request that I delete your personal data. I will action this within 30 days.</li>
                <li><strong>Right to restrict processing</strong> — you can ask me to pause processing your data in certain circumstances.</li>
                <li><strong>Right to data portability</strong> — you can request your data in a structured, commonly used format.</li>
                <li><strong>Right to withdraw consent</strong> — where processing is based on consent (e.g. newsletter), you can withdraw consent at any time without affecting the lawfulness of prior processing.</li>
                <li><strong>Right to object</strong> — you can object to processing based on legitimate interests.</li>
            </ul>
            <p>
                To exercise any of these rights, please <a href="{{ route('contact') }}">contact me</a> with the subject line <em>"Data Subject Request"</em>. I will respond within 30 calendar days.
            </p>
            <p>
                You also have the right to lodge a complaint with the
                <a href="https://ico.org.uk/make-a-complaint/" target="_blank" rel="noopener noreferrer">Information Commissioner's Office (ICO)</a>
                if you believe your data has been handled unlawfully.
            </p>

            <hr>

            <h2>7. Newsletter Unsubscribe</h2>
            <p>
                Every newsletter email I send contains an <strong>unsubscribe link</strong> at the bottom. Clicking
                this link will immediately remove you from the mailing list. Newsletter emails also support your email
                app's built-in one-click unsubscribe button.
            </p>
            <p>
                If you have a registered account on this website, you can also manage your newsletter subscription
                at any time via your
                <a href="{{ route('settings.newsletter') }}">account settings</a>
                (Settings → Newsletter). You can also request removal by
                <a href="{{ route('contact') }}">contacting me directly</a>.
            </p>

            <hr>

            <h2>8. Data Security</h2>
            <p>
                I take reasonable precautions to protect your personal data against unauthorised access, disclosure,
                or loss. The website is served over HTTPS. Access to stored contact messages and subscriber data is
                restricted to authenticated administrators only.
            </p>
            <p>
                Operational database backups are stored on restricted server storage with access limited to authorised
                administrators. When a backup archive is emailed for continuity or disaster recovery purposes, it is
                sent only to a designated administrator address, should be stored securely once archived, and should
                be deleted from the mailbox after archival. Where configured, backup archives may also be protected
                with archive encryption.
            </p>

            <hr>

            <h2>9. Third Parties</h2>
            <p>
                I do not sell, trade, or otherwise transfer your personal data for marketing purposes. Your data may
                be processed by service providers that support the operation of the website, including the hosting
                provider and the transactional email provider used to deliver site emails and operational backup
                messages. These providers act as data processors and are required to handle personal data in
                accordance with applicable data protection law.
            </p>
            <p>
                The contact form and newsletter signup are protected by Cloudflare Turnstile, which checks that a
                real person is submitting them. To do this, Cloudflare processes technical information about your
                browser and device, such as your IP address, when the check runs. It is used only to prevent spam
                and abuse.
            </p>
            @if ($analyticsEnabled)
                <p>
                    Website analytics are provided by Cloudflare Web Analytics, as described in section 2(c).
                    Cloudflare processes this data as a processor on my behalf; see
                    <a href="https://www.cloudflare.com/privacypolicy/" rel="noopener">Cloudflare's privacy policy</a>.
                </p>
            @endif

            <hr>

            <h2>10. Children's Privacy</h2>
            <p>
                This website is not directed at children under the age of 13. I do not knowingly collect personal
                data from children. If you believe a child has submitted personal data through this site, please
                <a href="{{ route('contact') }}">contact me</a> and I will delete it promptly.
            </p>

            <hr>

            <h2>11. Changes to This Policy</h2>
            <p>
                I may update this Privacy Policy from time to time. Any changes will be posted on this page with an
                updated revision date. I encourage you to review this page periodically to stay informed about how
                your data is protected.
            </p>

            <hr>

            <h2>12. Contact</h2>
            <p>
                If you have any questions about this Privacy Policy or how your data is handled, please get in touch
                via the <a href="{{ route('contact') }}">contact page</a>.
            </p>
        </div>
    </div>
</div>
