<?php if(!in_array($page, ['about', 'privacy', 'terms', 'contact'], true)): ?>
<h1><?=H::e($title)?></h1>
<?php endif; ?>
<?php if($page === 'about'): ?>
<section class="page-hero about-hero">
    <p class="eyebrow">About Creative Moth</p>
    <h1>The digital design marketplace built by designers, for designers.</h1>
    <p>Creative Moth is a marketplace for digital design files, creative assets, and the independent designers who make them. Buyers can shop individual digital products without needing a monthly membership, while designers can build storefronts, grow their audience, and sell creative work in a marketplace made for digital files.</p>
    <p><a href="/browse" class="btn">Browse Digital Designs</a> <a href="/sell" class="btn alt">Apply to Sell</a></p>
</section>

<section class="page-section card">
    <h2>Why Creative Moth exists</h2>
    <p>Digital designers deserve a marketplace that understands digital products. Too many platforms treat digital files like an afterthought, forcing designers to squeeze their work into systems that were not really built for SVGs, PNGs, templates, brushes, fonts, or downloadable creative files.</p>
    <p>Creative Moth was created to be different. Creative Moth gives digital designers a place to have their own storefront, share their style, sell their products, gain followers, participate in bundle events, and grow inside a platform made specifically for digital design.</p>
</section>

<section class="page-section">
    <div class="split-grid">
        <div class="card">
            <h2>Built for buyers</h2>
            <p>Buying digital files should be easy. Creative Moth helps buyers quickly find the files they need by browsing categories, searching keywords, checking POD permission, reviewing AI disclosure, and seeing whether additional license options are available.</p>
            <p>Whether you are making shirts, tumblers, stickers, websites, social media graphics, small business branding, printables, or craft projects, Creative Moth is designed to help you find creative files faster.</p>
        </div>
        <div class="card">
            <h2>Built for designers</h2>
            <p>Creative Moth is not just a file shop. Approved designers can create their own public storefront, upload digital products, add preview images, set pricing, choose product categories, manage tags, disclose how the product was created, and submit products for marketplace review.</p>
            <p>Each designer storefront is meant to feel like a mini website inside the marketplace, helping creators build a brand, grow a following, and earn from their digital work.</p>
        </div>
    </div>
</section>

<section class="page-section card">
    <h2>What you can shop on Creative Moth</h2>
    <p>Creative Moth is focused on digital files only. Buyers can browse and purchase SVG files, print-ready PNG files, seamless patterns, Canva templates, Procreate brushes and stamps, fonts, clipart, alphas, mockups, DTF-ready files, digital papers, business templates, stickers, printables, laser files, embroidery files, tumbler wraps, social media templates, website graphics, and other digital design resources.</p>
</section>

<section class="page-section card">
    <h2>Clear licensing and transparent product details</h2>
    <p>Digital product licensing can be confusing, so Creative Moth uses clear product information to help buyers understand what they are purchasing. Every product includes personal use by default. Some products may also offer additional license options depending on the designer’s settings.</p>
    <p>Product pages can show whether print-on-demand use is allowed, whether a commercial license is available, and whether the product is hand drawn, digitally created, AI assisted, or AI generated.</p>
    <p>Creative Moth does not support digital resale, file sharing, redistribution, or claiming another designer’s work as your own.</p>
</section>

<section class="page-section card">
    <h2>What makes Creative Moth different</h2>
    <p>Creative Moth is built specifically for digital design files. The marketplace focuses on the things digital buyers and designers actually need: clear product pages, designer storefronts, search and filters made for digital files, POD permission labels, license options, AI disclosure transparency, protected digital downloads, SEO-friendly product pages, category pages, and storefront pages.</p>
</section>

<section class="page-section card">
    <h2>Our mission</h2>
    <p>Our mission is to create a better home for digital design files and the people who create them. We want buyers to feel confident when shopping. We want designers to feel supported when selling. Most of all, we want Creative Moth to become a trusted marketplace where independent digital designers can grow.</p>
</section>

<section class="page-cta">
    <h2>Ready to explore Creative Moth?</h2>
    <p>Browse digital design files from independent creators or apply to build your own designer storefront.</p>
    <p><a href="/browse" class="btn">Shop Digital Designs</a> <a href="/sell" class="btn alt">Apply to Sell</a></p>
</section>
<?php elseif($page === 'contact'): ?>
<section class="page-hero contact-hero">
    <p class="eyebrow">Contact Creative Moth</p>
    <h1>Contact Creative Moth</h1>
    <p>Need help with a product, license, account, order, download, seller application, storefront, or product review? Start with the helpful links below, then email the right support address if you still need help.</p>
</section>

<section class="page-section card contact-content">
    <h2>Start here first</h2>
    <p>For product, license, account, order, or download questions, start with the relevant FAQ and include clear details when requesting help.</p>
    <ul>
        <li><strong>Buyers:</strong> Review the <a href="/buyer-faq">Buyer FAQ</a> and <a href="/licensing-help">Licensing Help</a>.</li>
        <li><strong>Sellers:</strong> Review the <a href="/seller-faq">Seller FAQ</a> and product review expectations listed there.</li>
        <li><strong>Orders and downloads:</strong> Log in and check your dashboard purchases and downloads.</li>
    </ul>
    <p>If you still need help, include the product or order details, your account email, the page URL involved, and a clear description of the issue when you contact support.</p>
</section>

<section class="page-section">
    <h2>Support emails</h2>
    <div class="split-grid">
        <article class="card">
            <h3>General Support</h3>
            <p><a href="mailto:support@creativemoth.com">support@creativemoth.com</a></p>
            <p>For general marketplace questions, account help, website issues, or questions that do not clearly fit buyer or seller support.</p>
        </article>

        <article class="card">
            <h3>Buyer Support</h3>
            <p><a href="mailto:buyers@creativemoth.com">buyers@creativemoth.com</a></p>
            <p>For help with purchases, order questions, downloads, license questions, product access, wishlist issues, followed designers, or buyer account support.</p>
        </article>

        <article class="card">
            <h3>Seller Support</h3>
            <p><a href="mailto:sellers@creativemoth.com">sellers@creativemoth.com</a></p>
            <p>For help with seller applications, storefront setup, product uploads, product review, listing questions, designer dashboard issues, seller accounts, or marketplace selling features.</p>
        </article>
    </div>
</section>

<section class="page-section card">
    <h2>What to include when you email</h2>

    <h3>Buyer support</h3>
    <p>Include your account email, order number if available, product name, designer or store name, the page URL involved, and a clear description of the issue.</p>

    <h3>Seller support</h3>
    <p>Include your account email, store name, product title if related, application status if related, the page URL involved, and a clear description of what you need help with.</p>

    <h3>General support</h3>
    <p>Include your account email if you have one, the page URL involved, and any details that help explain the issue.</p>

    <p>Please do not send multiple emails about the same issue unless you are adding important new information. Sending multiple messages may slow down the support process.</p>
</section>

<section class="page-section">
    <h2>Helpful links</h2>
    <div class="split-grid">
        <a href="/buyer-faq" class="card">
            <h3>Buyer FAQ</h3>
            <p>Help with purchases, downloads, accounts, and buyer features.</p>
        </a>

        <a href="/seller-faq" class="card">
            <h3>Seller FAQ</h3>
            <p>Help with applications, storefronts, uploads, and selling on Creative Moth.</p>
        </a>

        <a href="/licensing-help" class="card">
            <h3>Licensing Help</h3>
            <p>Understand personal use, commercial use, POD permission, and digital resale rules.</p>
        </a>

        <a href="/terms" class="card">
            <h3>Terms &amp; Conditions</h3>
            <p>Review buyer terms, seller terms, marketplace rules, and digital product policies.</p>
        </a>

        <a href="/privacy" class="card">
            <h3>Privacy Policy</h3>
            <p>Learn how Creative Moth collects, uses, and protects marketplace information.</p>
        </a>
    </div>
</section>

<section class="page-section card">
    <h2>Response time</h2>
    <p>Creative Moth reviews support emails as soon as possible. Some requests may take longer if they involve order details, download access, product review, seller applications, licensing questions, or technical issues.</p>
    <p>Creative Moth sells digital products only. We do not offer shipping support for physical items.</p>
</section>
<?php elseif($page === 'data-deletion'): ?>

<section class="page-hero">
    <p class="eyebrow">Creative Moth Privacy</p>
    <h1>Data Deletion Instructions</h1>
    <p>You may request deletion of personal information and social-media connection data associated with your Creative Moth account.</p>
</section>

<section class="page-section card policy-content">
    <h2>Request deletion of your data</h2>
    <p>To request deletion, visit our <a href="/contact">Contact Creative Moth</a> page and submit a request stating that you want your Creative Moth account data deleted.</p>

    <p>Please include the email address associated with your Creative Moth account so we can locate the correct account. We may need to verify your identity before completing the request.</p>

    <h2>Facebook and Instagram connection data</h2>
    <p>If you connected Facebook or Instagram to Creative Moth, your deletion request may also include information Creative Moth stored for that social-media connection.</p>

    <p>You may also disconnect your Facebook or Instagram connection from Creative Moth. Disconnecting the integration prevents Creative Moth from using that connection for future social publishing.</p>

    <h2>Information we may need to retain</h2>
    <p>Some records may need to be retained when required for legal, tax, accounting, fraud-prevention, payment, dispute, security, or marketplace compliance purposes. Information that is not required to be retained will be deleted or anonymized as appropriate.</p>

    <p>For additional information, review our <a href="/privacy">Privacy Policy</a>.</p>
</section>

<?php elseif($page === 'terms'): ?>

<section class="page-hero terms-hero">
    <p class="eyebrow">Creative Moth Terms</p>
    <h1>Terms &amp; Conditions</h1>
    <p>These Terms &amp; Conditions explain the rules for using Creative Moth, including buyer purchases, digital downloads, product licensing, designer storefronts, seller responsibilities, marketplace moderation, referrals, credits, and account use.</p>
    <p class="policy-date"><strong>Effective Date:</strong> June 29, 2026<br><strong>Last Updated:</strong> September 15, 2026</p>
</section>

<section class="page-section card policy-content terms-content">
    <h2>Welcome to Creative Moth</h2>
    <p>Creative Moth is a digital design marketplace where buyers can purchase digital design files and approved designers can sell digital products through their own storefronts.</p>
    <p>By using Creative Moth, creating an account, purchasing a product, applying to sell, uploading products, downloading files, or using any marketplace feature, you agree to these Terms &amp; Conditions.</p>

    <h2>1. About Creative Moth</h2>
    <p>Creative Moth is a marketplace for digital design files. Products sold on Creative Moth may include SVG files, print-ready PNG files, seamless patterns, Canva templates, Procreate brushes and stamps, fonts, clipart, alphas, mockups, DTF-ready files, digital papers, business templates, stickers, printables, laser files, embroidery files, tumbler wraps, social media templates, website graphics, and other digital products.</p>
    <p>Creative Moth does not sell physical products. Unless clearly stated otherwise, products sold through Creative Moth are digital downloads only.</p>

    <h2>2. Important definitions</h2>
    <p><strong>“Creative Moth,” “we,” “our,” or “us”</strong> means the Creative Moth marketplace.</p>
    <p><strong>“User,” “you,” or “your”</strong> means anyone who visits, creates an account, buys, sells, uploads, downloads, or otherwise uses Creative Moth.</p>
    <p><strong>“Buyer”</strong> means a user who browses, purchases, downloads, saves, follows, or otherwise interacts with products on Creative Moth.</p>
    <p><strong>“Designer,” “Seller,” or “Creator”</strong> means an approved user who sells digital products through Creative Moth.</p>
    <p><strong>“Product”</strong> means a digital product listed for sale on Creative Moth.</p>
    <p><strong>“Digital file”</strong> means any downloadable or accessible file, template, design, font, graphic, brush, pattern, mockup, or other digital item.</p>
    <p><strong>“Storefront”</strong> means a seller’s public profile or shop page inside Creative Moth.</p>
    <p><strong>“License”</strong> means permission to use a digital product under specific rules. Buying a product does not mean buying ownership of the copyright or intellectual property.</p>

    <h2>3. Eligibility</h2>
    <p>You must be able to legally agree to these Terms to use Creative Moth. If you are under the legal age to enter a contract where you live, you may only use Creative Moth with permission and supervision from a parent or legal guardian.</p>
    <p>Sellers must be at least 18 years old, or the age of majority where they live, whichever is older.</p>
    <p>Creative Moth is not intended for children under 13. Users under 13 may not create accounts, apply to sell, purchase products, or submit personal information through Creative Moth.</p>

    <h2>4. Account rules</h2>
    <p>You may need an account to buy products, download purchases, save wishlist items, follow designers, apply to sell, upload products, or access dashboard features.</p>
    <p>You agree to provide accurate account information, keep your login details private, use a secure password, update your information when needed, take responsibility for activity under your account, and contact Creative Moth if you believe your account has been accessed without permission.</p>
    <p>You may not create fake accounts, use another person’s account without permission, sell or transfer your account, use Creative Moth for fraud, spam, scams, harassment, illegal activity, or try to bypass account limits, download protections, or marketplace rules.</p>

    <h2>5. Marketplace role</h2>
    <p>Creative Moth provides a marketplace where independent designers can sell digital products to buyers. Designers are independent sellers. They are not employees, agents, partners, or representatives of Creative Moth.</p>
    <p>Creative Moth may review, approve, reject, remove, disable, or moderate products, accounts, storefronts, referrals, credits, sponsored placements, or other marketplace content when needed to protect buyers, sellers, the marketplace, or legal rights.</p>

    <h2>Buyer terms</h2>

    <h3>6. Buyer purchases</h3>
    <p>When you purchase a product on Creative Moth, you are purchasing a license to use the digital product under the rules shown on the product page and these Terms. You are not purchasing ownership of the design, copyright, trademark, product files, source files, or intellectual property unless a separate written agreement clearly says otherwise.</p>

    <h3>7. Digital downloads</h3>
    <p>Creative Moth sells digital products only. Because digital files can be accessed or downloaded after purchase, buyers are responsible for reviewing the product listing, license information, software requirements, and product details before checkout.</p>
    <p>Download access may require a valid account, completed order, successful payment, approved download permission, and compliance with these Terms.</p>

    <h3>8. Buyer license rules</h3>
    <p>Every product on Creative Moth includes personal use unless the product page says otherwise. Additional license options may be available depending on the seller’s product settings.</p>
    <p>Unless a product page clearly gives additional permission, buyers may not resell digital files, share digital files, redistribute digital files, upload files to file-sharing websites, claim a design as their own, sell the design as a digital download, turn the design into another digital product for resale, include the file in bundles or memberships, give the file away for free, or use the design in a way that violates another person’s rights.</p>

    <h3>9. Personal use</h3>
    <p>Personal use is included with every product by default. Personal use may include personal craft projects, personal gifts, personal home decor, personal apparel, personal stickers, personal printables, and non-commercial creative projects.</p>

    <h3>10. Commercial use</h3>
    <p>Commercial use may be available on some products. If commercial use is offered, the product page may show a commercial license option, commercial license price, or commercial license description.</p>
    <p>Commercial use does not automatically allow digital resale, file sharing, redistribution, selling editable files, selling templates using the original file, uploading to third-party marketplaces as a digital product, claiming the design as your own, trademarking the design, registering copyright for the design, or using the file in a way not allowed by the seller’s license.</p>

    <h3>11. Print-on-demand permission</h3>
    <p>Each product may show whether print-on-demand use is allowed or not allowed. If a product says POD allowed, you may use the product with print-on-demand services only within the license limits shown on the product page. If a product says POD not allowed, you may not upload that design to print-on-demand platforms or services.</p>

    <h3>12. AI disclosure</h3>
    <p>Products on Creative Moth may include AI disclosure labels such as No AI Used, AI Assisted, or AI Generated. These labels are intended to help buyers make informed decisions.</p>

    <h3>13. Refunds for buyers</h3>
    <p>Because Creative Moth sells digital products, purchases are generally final once files are accessed, downloaded, or made available.</p>
    <p>Refunds may be considered at Creative Moth’s discretion in situations such as duplicate accidental purchase, missing or inaccessible files, wrong file uploaded by the seller, product materially different from the listing, technical access issues that cannot be resolved, or unauthorized purchase confirmed after review.</p>
    <p>Refunds may not be granted for changing your mind, not reading the product description, not understanding software requirements, buying the wrong product by mistake, expecting a physical item, lack of knowledge about how to use the file, compatibility issues not caused by the seller or Creative Moth, or violating the product license or these Terms.</p>

    <h3>14. Buyer credits and referrals</h3>
    <p>One user account may be attached to only one immutable referrer. The referrer and new buyer each earn $1.50 after the buyer’s first completed order with a positive payment after credits. Fully credit-funded, refunded, failed, cancelled, unpaid, and unresolved review orders do not qualify; an order legitimately approved and completed after review may qualify.</p>
    <p>Creative Moth may offer buyer referral links, Marketplace Credits, Prize Credits, rewards, discounts, or other promotional credits. Marketplace Credits do not expire unless Creative Moth expressly states otherwise. Prize Credits may carry a stated expiration date. Credits may only be used on Creative Moth and may not be transferred, sold, exchanged for cash, withdrawn, or used outside the marketplace. Prize Credit used on merchandise is restored when an approved merchandise refund is financially reconciled. Partial refunds restore Prize Credit proportionally to the refunded portion of the post-Prize-Credit merchandise amount, up to the amount originally used. Restored Prize Credit returns to its original grant and remains subject to that grant’s original expiration or revocation status. Prize Credit is not available on Collab Bundles. Self-referrals, duplicate accounts, fraud, and abuse are forbidden. Creative Moth may reverse fraudulently awarded credit with an auditable adjustment; existing ledger history is never rewritten.</p>

    <h2>Seller and designer terms</h2>

    <h3>15. Applying to sell</h3>
    <p>Users may apply to become approved designers on Creative Moth. Creative Moth may review applications based on marketplace fit, product quality, originality, portfolio, design type, seller information, AI usage, and other business needs. Approval to sell is not guaranteed.</p>

    <h3>16. Seller storefronts</h3>
    <p>Approved designers may create a public storefront inside Creative Moth. Sellers may be able to manage their display name, store URL name, logo or avatar, banner image, bio, store announcement, social links, website link, featured products, product categories, and store SEO fields.</p>
    <p>Seller storefront content must be accurate, lawful, respectful, and not misleading.</p>

    <h3>17. Seller product listings</h3>
    <p>Sellers are responsible for creating accurate product listings, including product title, descriptions, preview images, price, tags, category, license settings, POD permission, AI disclosure, usage limits, and software requirements if needed.</p>
    <p>Sellers may not upload misleading product descriptions, fake previews, stolen files, copied designs, keyword spam, unrelated tags, or content that violates these Terms.</p>

    <h3>18. Seller ownership and rights</h3>
    <p>Sellers may only upload products they own, created, have licensed properly, or have full legal permission to sell. By uploading a product to Creative Moth, sellers confirm that they have the right to sell the product and that the product does not violate someone else’s copyright, trademark, privacy rights, publicity rights, or other legal rights.</p>
    <p>Sellers keep ownership of their own original work, but they give Creative Moth permission to display, promote, index, market, store, process, and deliver their product listings through the marketplace.</p>

    <h3>19. Prohibited seller content</h3>
    <p>Sellers may not upload, list, sell, or promote stolen designs, copyright-infringing content, trademark-infringing content, counterfeit goods, unauthorized fan art, unauthorized celebrity images, unauthorized brand logos, misleading mockups, false claims, malware, harmful files, pornographic or sexually exploitative content, hateful content, illegal content, scam files, or products that violate payment processor rules or Creative Moth policies.</p>

    <h3>20. AI disclosure for sellers</h3>
    <p>Sellers must accurately label each product using the AI disclosure options available in the product editor. Sellers may not hide, misrepresent, or falsely label AI-generated or AI-assisted products.</p>

    <h3>21. Seller license settings</h3>
    <p>Sellers are responsible for setting accurate license options. Every product includes personal use by default. Sellers may choose whether to offer additional license options when available. Sellers must clearly mark whether POD use is allowed or not allowed.</p>

    <h3>22. Digital resale is prohibited</h3>
    <p>Digital resale, redistribution, file sharing, and claiming another designer’s work as your own are prohibited by default. Sellers may not purchase products from Creative Moth and relist them as their own digital products.</p>

    <h3>23. Product review and approval</h3>
    <p>Creative Moth may require product review before products become public. Creative Moth may approve, reject, disable, archive, or remove products for reasons including poor quality, incomplete listing, wrong category, misleading title or description, missing files, incorrect license information, incorrect AI disclosure, stolen or infringing content, policy violations, buyer complaints, technical problems, or marketplace quality control.</p>

    <h3>24. Seller pricing</h3>
    <p>Sellers may set product prices within marketplace rules. Creative Moth may set minimum prices, maximum prices, discount rules, sale rules, bundle rules, sponsored listing pricing, category pricing rules, or other pricing controls.</p>

    <h3>25. Marketplace commission</h3>
    <p>There is no startup fee, monthly fee, or listing fee. Creative Moth charges a marketplace fee equal to 9% of each seller’s post-discount merchandise amount plus $0.30 once for that seller’s portion of a completed order. The $0.30 is not charged per product. Paid license add-ons are merchandise.</p>
    <p>Taxes are excluded from the marketplace-fee basis. Store credit is payment or funding and does not reduce the seller’s merchandise amount or fee basis. Stripe payment processing is absorbed by Creative Moth and is not deducted as a separate seller fee.</p>
    <p>Refunds, disputes, and chargebacks may change a seller’s final entitlement under the refund rules. If funds were already transferred, the resulting recovery may be applied against future seller earnings; completed transfers are not changed and no negative transfer is created.</p>

    <h3>26. Payments and seller payouts</h3>
    <p>Creative Moth may use a third-party payment processor for payments and seller payouts. Sellers may be required to create or connect a payment account, verify identity, provide tax information, accept payment processor terms, and complete onboarding before receiving payouts.</p>

    <h3>27. Refunds, chargebacks, and seller earnings</h3>
    <p>If a buyer receives a refund, dispute, chargeback, payment reversal, or order adjustment, seller earnings may be reduced, reversed, held, or deducted.</p>

    <h3>28. Taxes</h3>
    <p>Sellers are responsible for understanding and handling their own income taxes, business taxes, records, and tax obligations outside Creative Moth checkout. For Creative Moth marketplace checkout in the United States, applicable sales tax is handled through Creative Moth’s Stripe Tax configuration. Creative Moth does not provide tax advice.</p>

    <h3>29. Seller referrals</h3>
    <p>A buyer who later becomes a seller keeps the same original referrer. That referrer and the approved seller each earn $5.00 only after the seller’s first completed, non-refunded sale. Application or approval alone does not qualify.</p>
    <p>Creative Moth may offer designer referral rewards. Creative Moth may deny, pause, revoke, or adjust referral rewards if there is fraud, self-referral, duplicate accounts, abuse, fake sales, chargebacks, refunds, policy violations, or technical errors.</p>

    <h3>30. Creator ranks</h3>
    <p>Creative Moth currently calculates creator ranks only from qualifying completed paid sales: Bronze at 0, Silver at 25, Gold at 100, Platinum at 500, and Diamond at 1,500. One order counts once for each participating seller regardless of item count. Refunds remove a seller’s participation only when authoritative item-specific refund allocations leave that seller with no positive merchandise value. Creative Moth may change or discontinue the creator-rank program in the future by updating these Terms and applicable program information.</p>

    <h3>31. Sponsored listings and featured placements</h3>
    <p>Creative Moth may allow sellers to promote products, storefronts, collections, or bundle participation through sponsored listings or featured placements. Creative Moth does not guarantee sales, clicks, views, ranking, or profit from sponsored listings.</p>

    <h3>32. Bundle events</h3>
    <p>Creative Moth may offer marketplace-created bundle events. Bundle participation may include special rules for submission deadlines, product limits, approval review, bundle pricing, revenue split, marketplace commission, download access, promotion, and refund handling.</p>

    <h2>General marketplace terms</h2>

    <h3>33. Intellectual property</h3>
    <p>Creative Moth owns or controls the Creative Moth name, branding, website design, platform features, page layouts, marketplace structure, software, content created by Creative Moth, and related intellectual property.</p>
    <p>Sellers own their own original product content unless otherwise agreed. Buyers receive only the license rights granted through the product purchase.</p>

    <h3>34. Copyright and infringement reports</h3>
    <p>Creative Moth respects intellectual property rights. If you believe a product, listing, image, storefront, or other content violates your copyright, trademark, or other rights, contact Creative Moth with enough information to review the claim.</p>
    <p>Creative Moth may remove or disable content that appears to violate intellectual property rights and may restrict users who repeatedly upload infringing content.</p>

    <h3>35. Prohibited user activity</h3>
    <p>Users may not break the law, violate these Terms, use Creative Moth for fraud or scams, harass others, upload malware, bypass download protections, scrape marketplace content, manipulate search or marketplace activity, create fake purchases, use stolen payment methods, impersonate others, or violate intellectual property rights.</p>

    <h3>36. Account suspension or termination</h3>
    <p>Creative Moth may suspend, restrict, disable, or close an account if the user violates these Terms, creates risk, harms the marketplace, breaks the law, abuses features, infringes rights, or creates security concerns.</p>

    <h3>37. Third-party services</h3>
    <p>Creative Moth may use third-party services for payments, hosting, email, analytics, security, support, file storage, fraud prevention, and marketplace tools. Third-party services may have their own terms and privacy policies.</p>

    <h3>38. Website availability</h3>
    <p>Creative Moth may update, pause, repair, test, change, or discontinue parts of the website at any time. Creative Moth does its best to keep the marketplace available, but does not guarantee that the site will always be uninterrupted, error-free, secure, or available.</p>

    <h3>39. Search, ranking, and visibility</h3>
    <p>Creative Moth may use search, filters, categories, tags, product quality, sales, creator rank, sponsored listings, marketplace activity, buyer behavior, or other factors to organize and display products.</p>
    <p>Creative Moth does not guarantee sellers any specific search placement, ranking, traffic, views, clicks, sales, followers, income, or exposure.</p>

    <h3>40. Disclaimers</h3>
    <p>Creative Moth is provided on an “as is” and “as available” basis. Creative Moth does not guarantee that every product will meet every buyer’s needs, every file will work with every software program, every seller will make sales, every download will be uninterrupted, or marketplace features will always stay the same.</p>

    <h3>41. Limitation of liability</h3>
    <p>To the fullest extent allowed by law, Creative Moth is not responsible for indirect, incidental, special, consequential, or punitive damages, including lost profits, lost sales, lost data, lost business, lost goodwill, or marketplace interruption.</p>

    <h3>42. Indemnification</h3>
    <p>You agree to defend, indemnify, and hold Creative Moth harmless from claims, losses, damages, costs, fees, or expenses related to your use of Creative Moth, your violation of these Terms, your uploaded content, your product listings, your storefront content, your infringement of another person’s rights, your misuse of digital products, your violation of law, or your fraud, abuse, or misconduct.</p>

    <h3>43. Changes to these Terms</h3>
    <p>Creative Moth may update these Terms from time to time. When this page is updated, the “Last Updated” date may also be updated. Your continued use of Creative Moth after changes means you accept the updated Terms.</p>

    <h3>44. Contact</h3>
    <p>If you have questions about these Terms &amp; Conditions, visit the <a href="/contact">Contact page</a>.</p>
</section>

<?php elseif($page === 'privacy'): ?>
<section class="page-hero privacy-hero">
    <p class="eyebrow">Creative Moth Privacy Policy</p>
    <h1>Privacy Policy</h1>
    <p>This Privacy Policy explains how Creative Moth collects, uses, protects, and stores information when you visit the marketplace, create an account, apply to sell, purchase products, upload products, download files, or otherwise use the site.</p>
    <p class="policy-date"><strong>Effective Date:</strong> June 29, 2026<br><strong>Last Updated:</strong> June 29, 2026</p>
</section>

<section class="page-section card policy-content">
    <h2>1. Information we collect</h2>
    <p>Creative Moth collects information you provide directly, information created when you use the marketplace, and limited technical information that helps the website function, protect accounts, and deliver digital downloads.</p>

    <h3>Account information</h3>
    <p>When you create an account, we may collect your name, email address, password login information, account role, account status, referral source, and account activity. Passwords are stored securely. Creative Moth does not store plain text passwords.</p>

    <h2>2. Buyer information</h2>
    <p>If you use Creative Moth as a buyer, we may collect marketplace activity such as products viewed, products wishlisted, designers followed, cart activity, purchase history, download history, selected license details, marketplace credit activity, and support requests.</p>

    <h2>3. Designer and seller information</h2>
    <p>If you apply to become a designer or sell products on Creative Moth, we may collect application details, display name, desired store name or store URL name, bio, portfolio links, social links, website link, product types, AI usage details, storefront images, store announcements, product listings, preview images, protected digital product files, pricing, license settings, POD permission settings, AI disclosure labels, sales records, referral activity, and creator rank progress.</p>
    <p>Some designer information may be shown publicly on storefronts, product pages, search results, category pages, and other public marketplace pages.</p>

    <h2>4. Product and upload information</h2>
    <p>When designers upload products, Creative Moth may collect and store product titles, descriptions, pricing, preview images, protected digital download files, tags, categories, license settings, POD permission, AI disclosure, product status, sales count, view count, and wishlist count.</p>
    <p>Preview images and public product details may be visible on the marketplace. Protected digital download files are not intended to be publicly accessible and are only available through approved download access after purchase.</p>

    <h2>5. Purchase and payment information</h2>
    <p>When you make a purchase, Creative Moth may collect order-related information including your buyer account, products purchased, designer connected to each product, license selected, order number, subtotal, credits applied, total amount, purchase date, and download access.</p>
    <p>Creative Moth may use a third-party payment processor to process payments. Payment processors may collect and process payment details, billing details, fraud prevention information, and other information needed to complete transactions. Creative Moth does not intend to store full credit card numbers on its own servers.</p>

    <h2>6. Download and security logs</h2>
    <p>Because Creative Moth sells digital files, download-related information may be collected to protect designers, buyers, and the marketplace. Download logs may include user account, product downloaded, file downloaded, IP address, device or browser information, and date and time of download.</p>

    <h2>7. Information collected automatically</h2>
    <p>When you visit Creative Moth, certain information may be collected automatically, such as IP address, browser type, device type, operating system, pages visited, referring pages, date and time of visit, general location based on IP address, and website performance data.</p>

    <h2>8. Cookies and similar technologies</h2>
    <p>Creative Moth uses cookies and similar technologies to help the website function properly. Cookies may be used for login sessions, CSRF protection, cart workflows, basic preferences, account security, and marketplace functionality.</p>
    <p>You can usually adjust cookie settings through your browser. Some parts of the website may not work correctly if cookies are disabled. If Creative Moth later uses analytics, advertising pixels, or similar tracking tools, this policy may be updated to describe those tools more clearly.</p>

    <h2>9. How we use information</h2>
    <p>Creative Moth may use collected information to create and manage accounts, allow buyers to browse and purchase digital products, allow designers to apply and sell products, process orders, provide download access, track license details, display storefronts and product listings, manage wishlists and followed designers, prevent fraud and abuse, protect digital downloads, provide customer support, send account-related emails, improve search and browsing, maintain marketplace security, review designer applications, review products, track referrals and credits, and comply with legal, tax, security, or business obligations.</p>

    <h2>10. Public marketplace content</h2>
    <p>Some information you provide may be public, including designer display name, bio, storefront logo or avatar, storefront banner, store announcement, social links, website link, product listings, preview images, product descriptions, product tags, product categories, AI disclosure labels, POD permission labels, and reviews or ratings if those features are offered.</p>
    <p>Please do not include private information in public bios, product descriptions, reviews, or storefront content.</p>

    <h2>11. How we share information</h2>
    <p>Creative Moth does not sell your personal information for money. Information may be shared only when needed to operate the marketplace, provide services, process payments, protect the site, or comply with legal requirements.</p>
    <p>Information may be shared with payment processors, website hosting providers, email service providers, security and fraud prevention tools, analytics providers if used, customer support tools if used, legal or tax professionals, and law enforcement or government authorities when legally required.</p>

    <h2>12. Email communications</h2>
    <p>Creative Moth may send emails related to your account or marketplace activity, including account verification, password resets, order confirmations, download access, license receipts, designer application updates, product approval or rejection notices, customer support responses, important policy updates, and marketplace security notices.</p>
    <p>If marketing emails are offered, you will be able to unsubscribe from those emails. Important account, purchase, legal, or security emails may still be sent when necessary.</p>

    <h2>13. Referrals, credits, and marketplace activity</h2>
    <p>Creative Moth may offer referral links, marketplace credits, creator ranks, sponsored listings, bundle events, and other marketplace features. To support these features, we may track referral source, referred account, qualifying purchases, credit balance, credit transactions, designer sales counts, creator rank progress, sponsored listing impressions and clicks, bundle participation, and marketplace commission records.</p>

    <h2>14. Designer earnings and payouts</h2>
    <p>If you sell on Creative Moth, information may be collected and processed to calculate marketplace commissions, seller earnings, referral rewards, payment status, refund status, and payout status.</p>
    <p>If a third-party payment provider is used for seller payouts, that provider may collect additional information to verify identity, prevent fraud, process payments, and meet legal or financial requirements.</p>

    <h2>15. How we protect information</h2>
    <p>Creative Moth uses reasonable security measures to help protect personal information, account information, orders, and protected digital files. These measures may include secure password storage, protected sessions, restricted admin access, restricted seller access, CSRF protection, prepared database statements, file upload validation, protected download routes, download access checks, security logging, and limiting access to personal information.</p>
    <p>No website, server, or online system can guarantee perfect security. You are responsible for keeping your login information private and using a strong password.</p>

    <h2>16. How long we keep information</h2>
    <p>Creative Moth keeps information for as long as needed to provide marketplace services, maintain account records, protect digital downloads, complete orders, support tax or legal obligations, resolve disputes, prevent fraud, and operate the website.</p>
    <p>If you request account deletion, some information may still be kept when required for legal, tax, security, fraud prevention, payment, marketplace integrity, or recordkeeping reasons.</p>

    <h2>17. Your choices</h2>
    <p>Depending on your location and account type, you may have the right to access personal information we have about you, correct inaccurate account information, request deletion of certain information, close your account, unsubscribe from marketing emails, change browser cookie settings, or contact us with privacy questions.</p>
    <p>Some information may need to be kept for legal, tax, security, fraud prevention, order history, license records, or marketplace protection reasons.</p>

    <h2>18. Children’s privacy</h2>
    <p>Creative Moth is not intended for children under 13. We do not knowingly collect personal information from children under 13. If we learn that we have collected personal information from a child under 13, we will take steps to delete it.</p>

    <h2>19. Third-party links</h2>
    <p>Creative Moth may include links to designer websites, social media pages, portfolio links, payment providers, or other third-party websites. Creative Moth is not responsible for the privacy practices, content, or policies of third-party websites.</p>

    <h2>20. Changes to this Privacy Policy</h2>
    <p>This Privacy Policy may be updated as Creative Moth grows, adds features, changes tools, or updates marketplace practices. When this page is updated, the “Last Updated” date at the top of the policy may also change.</p>

    <h2>21. Contact</h2>
    <p>If you have questions about this Privacy Policy or how your information is handled, visit the <a href="/contact">Contact page</a>.</p>
</section>
<?php elseif($page === 'licensing-help'): ?>
<?php
$globalLicenseTerms = [
    'All licenses are non-exclusive and non-transferable. Purchasing a file gives you permission to use the file under the license purchased. It does not give you ownership of the design.',
    'All designs remain the intellectual property of the original designer or seller.',
    'You may not share, gift, trade, copy, upload, transfer, resell, modify for resale, or distribute the digital files unless the purchased license specifically allows it.',
    'You may not claim the design as your own, copyright it, trademark it, register it, or use it as a logo or main brand identity.',
    'Files must remain private and protected at all times.',
    'Visible watermarks are required on mockups, product previews, listing images, customer previews, and promotional images when displaying the design online.',
    'Any violation may result in revoked access, removal from the platform, denied future purchases, DMCA takedowns, account reports, and/or legal action.',
];

$licenseTypes = \App\Core\Database::rows('select license_key,name,description from license_types where is_active=1 order by sort_order,id');
?>
<section class="card">
    <h2>Creative Moth Licensing Help</h2>
    <p>Creative Moth products may include different license options depending on what the seller enables for that listing. Personal use is included with the product base price. Other license permissions may be offered as add-ons, and sellers may set those add-ons as free or paid.</p>
    <p>Always review the product page, selected license options, order details, and seller-provided product information before using a file.</p>
    <p><strong>Digital Product License:</strong> When a seller enables this permission, a buyer may use the purchased asset as part of a finished digital product they create and sell. The asset must be modified or incorporated into a new completed design. The seller's original/source file may not be resold as-is, redistributed, shared, given away, sublicensed, uploaded or provided as the original file, or exposed to the end customer as a separate or extractable file. The buyer may not represent the seller's original asset as their own standalone digital file.</p>
</section>

<section class="card">
    <h2>Global License Terms</h2>
    <p>These terms apply to every license type unless a specific license clearly says otherwise.</p>
    <ul>
        <?php foreach($globalLicenseTerms as $term): ?>
            <li><?=\App\Core\Helpers::e($term)?></li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="card">
    <h2>License Types</h2>
    <p>The license descriptions below explain what each permission type allows and does not allow. Not every product will offer every license type.</p>

    <?php foreach($licenseTypes as $license): ?>
        <article class="license-help-entry">
            <h3><?=\App\Core\Helpers::e($license['name'])?></h3>
            <p><?=nl2br(\App\Core\Helpers::e($license['description']))?></p>
        </article>
    <?php endforeach; ?>
</section>

<section class="card">
    <h2>Important Buyer Reminders</h2>
    <ul>
        <li>Only purchase the license permissions you actually need for your intended use.</li>
        <li>If a license option is not available on a product, that permission is not included for that product.</li>
        <li>A license price of $0.00 means the seller has chosen to include that permission for free on that product. It still must be selected when required.</li>
        <li>Digital resale, file sharing, redistribution, claiming ownership, trademarking, and uploading files for unauthorized access are prohibited unless a purchased license specifically allows the exact use.</li>
    </ul>
    <p>Need help? Review the <a href="/buyer-faq">Buyer FAQ</a>, <a href="/seller-faq">Seller FAQ</a>, <a href="/terms">Terms</a>, or <a href="/contact">Contact page</a>.</p>
</section>

<?php elseif($page === 'buyer-faq'): ?>
<section class="card"><h2>Buyer questions</h2><h3>How do I find products?</h3><p>Use <a href="/browse">Browse</a>, category pages, and product search filters.</p><h3>Do I need an account?</h3><p>An account is used for checkout, purchases, protected downloads, wishlists, and follows.</p><h3>Where are downloads?</h3><p>After checkout, log in and visit dashboard purchases or downloads.</p><h3>Can I use files commercially or for POD?</h3><p>Only when the product page and selected license allow it. Read <a href="/licensing-help">Licensing Help</a>.</p><h3>What if a file is missing or unclear?</h3><p>Use the <a href="/contact">Contact</a> page and include your order details, product name, account email, and a clear description of the missing file, unclear license, or download problem.</p><h3>Are refunds automatic?</h3><p>Refunds are not automatic. Digital product concerns are reviewed based on order details, download/access issues, duplicate purchase concerns, file problems, and the license information shown before purchase.</p></section>
<?php elseif($page === 'seller-faq'): ?>
<?php $commissionPercent = (int)round(\App\Services\StripeService::commissionRate() * 100); ?>
<section class="page-hero">
    <p class="eyebrow">Seller FAQ</p>
    <h1>Seller FAQ</h1>


    <p>Helpful answers for applying to sell, setting up your storefront, adding products, choosing licenses, understanding payouts, and keeping listings clear for buyers.</p>
</section>

<section class="notice warning" style="margin:1rem 0;padding:.9rem 1rem;">
    <strong>Trademark &amp; Copyright Policy:</strong>
    Creative Moth does not allow unauthorized third-party trademarked or copyrighted content.
    Repeated attempts to submit prohibited content, or attempts to bypass our checks by misspelling,
    abbreviating, disguising, or using alternate names for protected content, may result in the store being disabled.
</section>

<section class="card page-section">
    <h2>Applying and onboarding</h2>
    <h3>How do I apply to sell?</h3>
    <p>Start at <a href="/sell">Apply to Sell</a>. Create or log in to an Creative Moth account, then submit the seller application with your store name, preferred store URL name, bio, portfolio or website, design types, and AI-use disclosure.</p>
    <h3>Is an account the same as being a seller?</h3>
    <p>No. An account lets you log in and use buyer features. Applying to sell submits your information for review. Approval means Creative Moth has accepted your seller account. Onboarding is the final setup step where you complete storefront and Stripe payout requirements before regular seller tools unlock.</p>
    <h3>Why is seller approval manual?</h3>
    <p>Creative Moth reviews sellers manually to protect buyers, reduce infringement risk, and keep marketplace listings high quality. Approval is based on marketplace fit, originality, portfolio or product examples, policy compliance, and readiness to sell digital products.</p>
</section>
<section class="card page-section">
    <h2>Store setup and payouts</h2>
    <h3>What should I set up in my store?</h3>
    <p>Your store should include a clear display name, store URL name, bio, avatar or logo, banner image, optional social links, and any announcement buyers should see. Keep store information accurate and professional.</p>
    <h3>How do Stripe payouts work?</h3>
    <p>Creative Moth processes buyer checkout through Stripe, and seller payouts are handled through Stripe Connect. Approved sellers must complete Stripe onboarding before they can receive payouts. There is no startup fee, monthly fee, or listing fee. Creative Moth charges 9% + $0.30 when you make a sale. Stripe payment processing is handled by Creative Moth and is not deducted as a separate seller fee. The $0.30 applies once to each seller’s portion of a completed order, not to every product.</p>
    <p>When earnings are paid out can depend on Stripe processing, your Stripe account status, refunds, disputes, and any platform payout rules. Keep your Stripe account information accurate so Stripe can review and send payouts without avoidable delays.</p>
    <h3>What about sales tax?</h3>
    <p>Creative Moth handles applicable checkout sales tax through Stripe Tax at checkout. Sellers should still track their own income, expenses, records, business registrations, and tax obligations. Creative Moth does not provide tax advice.</p>
</section>
<section class="card page-section">
    <h2>Products and review</h2>
    <h3>When can I add products?</h3>
    <p>Product tools unlock after your seller application is approved and onboarding is complete, including storefront setup and Stripe payout readiness.</p>
    <h3>How does product review work?</h3>
    <p>Products can be saved as drafts or submitted for review. Submitted products are reviewed before becoming public. Creative Moth may approve, reject, disable, or request changes for listings that are incomplete, unclear, miscategorized, infringing, misleading, low quality, or not aligned with marketplace policies.</p>
    <h3>What does a CSRF or session form error mean?</h3>
    <p>CSRF means Cross-Site Request Forgery. It is a security protection used on forms to help make sure a form submission came from the real Creative Moth page and your current session. If you see a CSRF or session error, refresh the page, log back in if needed, and submit the form again.</p>
    <h3>What happens if a product is rejected?</h3>
    <p>A rejected product is not public. Review any reason provided, update the listing, files, previews, category, AI disclosure, or license details as needed, then submit it again when ready.</p>
    <h3>What should preview images and product files include?</h3>
    <p>Preview images should accurately show what buyers receive and may be watermarked automatically. Product files should match the listing, be organized, and include the file types, instructions, or usage notes buyers need.</p>
</section>
<section class="card page-section">
    <h2>Licenses and presets</h2>
    <h3>How do license options work?</h3>
    <p>Every product includes personal use with the base price. Depending on the product, sellers may enable additional license permissions such as commercial, digital product, POD, wholesale, fabric, VA, reseller, or extended commercial use. Product-level license settings are what buyers see and what checkout records for the order.</p>
    <h3>Can I save default license settings?</h3>
    <p>Yes. Store-level license presets let you save default enabled license options, prices, and descriptions for new products. Presets are optional, only prefill new product forms, and do not change existing products. You can still edit licenses per product before saving.</p>
    <p>For details on license language, review <a href="/licensing-help">Licensing Help</a>.</p>
</section>
<section class="card page-section">
    <h2>Seller referrals</h2>

    <h3>How does the seller referral program work?</h3>
    <p>Approved Creative Moth sellers can refer new sellers using their seller referral link. Once attached, the referred account keeps that original referrer and cannot switch to a different referrer later.</p>

    <h3>When does the 1% referral commission start?</h3>
    <p>If the referring seller is approved when the referred seller reaches their first qualifying completed, non-refunded sale, the referrer begins earning 1% of that referred seller's net seller earnings after Creative Moth's marketplace fee.</p>

    <h3>Does the commission reduce the referred seller's payout?</h3>
    <p>No. The referral commission is funded by Creative Moth and is not deducted from the referred seller's payout.</p>

    <h3>What happens after 90 days without a qualifying sale?</h3>
    <p>Each qualifying completed, non-refunded sale resets the 90-day activity period. If 90 consecutive days pass without another qualifying sale, the referral commission permanently ends and does not restart.</p>

    <h3>What if the referred seller's store is disabled?</h3>
    <p>Disabling a store temporarily pauses new referral commission. It does not automatically end the referral relationship. The 90-day inactivity period continues, and commission can resume if the store is restored before that period expires.</p>

    <h3>What if the referred seller deletes their store or account?</h3>
    <p>Permanent deletion permanently ends new referral commission. Commission already earned remains payable.</p>

    <h3>What happens with refunds?</h3>
    <p>Refunds and reversals reduce or reverse the related referral commission.</p>

    <h3>How are referral commissions paid?</h3>
    <p>Referral commissions are paid through the referring seller's connected Stripe payout account using Creative Moth's existing payout system.</p>
</section>

<section class="card page-section">
    <h2>Refunds, responsibilities, and support</h2>

    <h3>Do I need a registered business to sell?</h3>
    <p>Creative Moth supports individual sellers and registered businesses where Stripe onboarding is available. Your ability to register as an individual depends on your country, Stripe's requirements, and applicable local laws. Stripe approval does not replace any required business registration or tax obligations in your country.</p>

    <h3>What information does Stripe require?</h3>
    <p>Stripe may request your legal name, date of birth, residential address, identity documents, identity verification, tax identification information, business details and eligible bank account information. Requirements vary by country and account type. Submit sensitive verification information directly through Stripe's secure onboarding process, not by email.</p>

    <h3>How are my payments processed?</h3>
    <p>Creative Moth processes marketplace customer payments through Stripe and transfers each seller's eligible earnings to their connected Stripe Express account. Stripe manages the connected account and bank payout process.</p>

    <h3>Can Stripe debit my linked bank account?</h3>
    <p>Stripe may debit a linked bank account to recover a negative connected account balance, depending on the account configuration, country, and applicable Stripe terms. This is separate from Creative Moth's seller earnings adjustments. Contact support if you have questions before completing your payout setup.</p>

    <h3>What happens if a refund occurs after my earnings have been transferred?</h3>
    <p>Under Creative Moth's Terms, recovery of previously transferred seller earnings may be applied against future seller earnings. Completed transfers are not changed under this recovery process, and no negative transfer is created. This does not override Stripe's separate connected account terms or negative balance recovery rights.</p>

    <p>For more information, review our <a href="/terms">Terms</a>, <a href="https://stripe.com/legal/connect-account">Stripe Connected Account Agreement</a>, or contact <a href="mailto:sellers@creativemoth.com">sellers@creativemoth.com</a>.</p>

    <h3>How are refunds and cancellations handled?</h3>
    <p>Digital purchases are generally final once files are accessed or made available, but Creative Moth may review issues such as duplicate purchases, missing files, inaccessible downloads, incorrect uploads, or listings that materially differ from what was promised. Refunds, disputes, chargebacks, or adjustments may affect seller earnings.</p>
    <h3>What are seller responsibilities?</h3>
    <p>Sellers are responsible for original work or properly licensed content, legal rights to sell every file, accurate listings, clear license settings, correct AI disclosure, safe files, responsive communication, and compliance with marketplace policies.</p>
    <h3>Where can sellers get help?</h3>
    <p>Review <a href="/licensing-help">Licensing Help</a>, <a href="/terms">Terms</a>, and the <a href="/contact">Contact page</a>. When contacting support, include your account email, store name, product title if relevant, page URL, and a clear description of the issue.</p>
</section>
<?php endif; ?>
