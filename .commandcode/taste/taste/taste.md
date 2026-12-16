# Taste
- Prefers minimal exploration: read only the relevant files/sections rather than whole files, avoid excessive terminal spelunking, and scope test runs to the code that was just changed. Confidence: 0.75
- For seeders/demo accounts, prefers plaintext credentials written directly and visibly in the seeder (no `.env` indirection, no forced password-change on first login). Confidence: 0.7
- Does not want browser-print (`window.print()`) buttons in receipt/transaction UI — printing goes through the thermal printer (RawBT) path only, handing off to the RawBT app installed on the client's Android device (rawbt: scheme) rather than printing from the server or the page. Confidence: 0.65
- Expects every modal/dialog to have an explicit, visible close control (X in the header and/or a "Tutup" button), not just a primary action. Confidence: 0.6
- Wants all money/nominal inputs to display Indonesian Rupiah thousand-separator formatting as the user types (`100000` → `100.000`), not raw digits. Confidence: 0.7
- Wants white/secondary buttons to have a clearly visible pink (brand) border — subtle borders are considered poor UX. Confidence: 0.6
