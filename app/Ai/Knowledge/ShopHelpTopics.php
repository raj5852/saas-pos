<?php

namespace App\Ai\Knowledge;

class ShopHelpTopics
{
    /**
     * @return array<string, string>
     */
    public static function bodies(): array
    {
        return [
            'dashboard' => <<<'TOPIC_DASHBOARD'
What: Dashboard is the shop home page. It shows a quick view of the shop.
Why: The user can see sale, due, return, expense, purchase, profit, and SMS balance without opening each report.
Where: Dashboard is the first item in the sidebar, above the groups. The page link is DASHBOARD_PATH. After login, a user whose role includes Dashboard opens this page.
How to go: Open Dashboard in the sidebar, or use [ড্যাশবোর্ড খুলুন](DASHBOARD_PATH).
What is on the page:
1. Subscription notice, only when the shop end date is today or within the next 7 days. It shows the end date and a WhatsApp renew link.
2. Summary cards: Net Sale, Sale Due, Sale Return, Expense, Net Purchase, Purchase Due, Profit, Total SMS Available.
3. Yearly Report: a bar chart of purchased amount and sold amount for each month of the current year.
4. Recent transactions: the latest five account movements. Date, Account, Type, Amount. All accounts opens Accounts.
5. Top selling products: the five products with the highest quantity sold. Product, Qty sold, Sales. All products opens Products.
A widget shows only when that user's role allows it. Dashboard itself needs the Dashboard permission.
The user can read these figures and open All accounts or All products. Dashboard has no create or edit form.
TOPIC_DASHBOARD,
            'pos' => <<<'TOPIC_POS'
What: POS is the sale screen. The user adds products to a cart, takes payment, and saves the sale.
Why: This is where a shop bill is made. Stock goes down, the invoice is saved, and cash goes into the chosen account.
Where: Open Sale & Purchase → POS. The page link is POS_PATH. POS needs the POS permission.
How to go: Open Sale & Purchase → POS, or use [পিওএস খুলুন](POS_PATH).
What is on the page:
1. Left side cart: Scan Barcode, Search Serial when the shop has IMEI on, product name search, sale date, customer select, Add customer, cart lines, Total, and Payment.
2. Right side products: Search name or code, Category, product cards with stock, Previous and Next.
3. Cart line: Name, Quantity, Price, Sub T, remove. A line with a sub unit has main qty and sub qty. An IMEI line uses tag count as quantity.
4. Payment modal: Paying Items, Total Receivable, Discount, After Discount, Still to pay, Note, Pay from accounts, Fill due, Add another account, Customer wallet when the customer has advance, SMS send when the customer has a phone, CANCEL, ORDER.
How to sell:
1. Open POS.
2. Scan a barcode, search a product name, or tap a product card.
3. Set quantity and price if needed.
4. Choose a customer. Walk-in is the default. Add can create a new customer.
5. Click Payment.
6. Discount is optional. 50 takes 50 off. 50% takes half off.
7. Choose one or more enabled accounts and amounts. A normal customer may leave due. Walk-in must pay in full, or the panel says Walk-in customer does not support due.
8. Click ORDER. A saved sale opens the sale invoice. A failed check leaves the cart.
Sale date defaults to today.
Search Serial shows only when Settings has IMEI on. An IMEI sale needs unsold tags. Quantity cannot be more than available stock.
A user can ask:
- POS কী?
- POS কোথায়?
- POS কেন লাগে?
- POS-এ কী কী আছে?
- POS-এ কীভাবে বিক্রি করব?
- বারকোড দিয়ে পণ্য কীভাবে যোগ করব?
- কাস্টমার কীভাবে বেছে নেব বা নতুন কাস্টমার যোগ করব?
- ডিসকাউন্ট কীভাবে দেব?
- একাধিক অ্যাকাউন্ট দিয়ে পেমেন্ট কীভাবে করব?
- কাস্টমার অগ্রিম কীভাবে ব্যবহার করব?
- ওয়াক-ইন কাস্টমারে বাকি রাখা যায় কি?
- IMEI পণ্য POS-এ কীভাবে বিক্রি করব?
- পেমেন্টের পর কোন পেজ খোলে?
TOPIC_POS,
            'sales' => <<<'TOPIC_SALES'
What: Sales is the list of saved sale bills. New sales are made on POS, not on this page.
Why: The user can find a bill, see due and profit, print, take due payment, edit, return, or delete a sale.
Where: Open Sale & Purchase → Sales. The page link is SALES_PATH. Sales needs the Sales permission.
How to go: Open Sale & Purchase → POS is for a new sale. Open Sale & Purchase → Sales for the bill list, or use [বিক্রয় খুলুন](SALES_PATH).
What is on the page:
1. Four boxes: Sold Today, Today Received, Today Profit, Total Sold. Sold Today and Total Sold are receivable minus product returned. These ignore the table filters.
2. Filters: Bill No, Start date, End date, Customer, Product. IMEI filter shows only when Settings has IMEI on. A blank filter leaves the list unchanged.
3. Table columns: Invoice No., Customer, Items, IMEI when Settings has IMEI on, Date, Discount, Receivable, Paid, Product Returned, Due, Purchase Cost, Profit, Status. Status is Paid or Due.
4. Export PDF downloads the current page.
5. Row Actions: Print, Chalan Print, Edit, Show report, Return, Return list, Add payment when due is above 0, Delete.
A user can:
1. Search a bill by Bill No, date, customer, product, or IMEI.
2. Print the sale invoice or chalan.
3. Open Show report to see Receivable, Paid, Sale Due, payments, and returns.
4. Add payment on a due bill. Cash and customer advance can be used. Payment cannot be more than the due.
5. Edit a sale. A sale with a return cannot be edited. The panel says Cannot update: this sale has a return.
6. Return products from Return.
7. Open Return list for that invoice.
8. Delete a sale. A sale with a return cannot be deleted. The panel says Cannot delete: this sale has a return.
Newest date shows first. Walk-in customer name is not a link. Another customer name opens the Customers list.
A user can ask:
- Sales কী?
- Sales কোথায়?
- Sales কেন লাগে?
- Sales পেজে কী কী আছে?
- বিক্রয়ের তালিকা কীভাবে দেখব?
- বিল নম্বর দিয়ে বিক্রি কীভাবে খুঁজব?
- আজকের বিক্রি কোথায় দেখব?
- বাকি বিলে পেমেন্ট কীভাবে যোগ করব?
- ইনভয়েস বা চালান কীভাবে প্রিন্ট করব?
- বিক্রি কীভাবে এডিট বা ডিলিট করব?
- রিটার্ন কীভাবে করব?
- পিডিএফ কীভাবে এক্সপোর্ট করব?
- IMEI দিয়ে বিক্রি কীভাবে খুঁজব?
TOPIC_SALES,
            'returns' => <<<'TOPIC_RETURNS'
What: Returns is the list of saved sale returns. A new return is made from Sales → Return, not from this list.
Why: The user can find a return, see what came back, and delete a return when the rules allow it.
Where: Open Sale & Purchase → Returns. The page link is RETURNS_PATH. Returns needs the Returns permission.
How to go: Open Sale & Purchase → Returns, or use [রিটার্ন খুলুন](RETURNS_PATH). To make a new return, open Sales, then Actions → Return.
What is on the page:
1. Filters: Start date, End date, Invoice no, Customer. IMEI filter shows only when Settings has IMEI on. Start and end compare the sale date. A blank filter leaves the list unchanged.
2. Table columns: Bill No., Customer, Items, IMEI when Settings has IMEI on, Sell Date, Discount, Total.
3. Row action: Delete.
How to return a sale:
1. Open Sales.
2. On that bill click Actions → Return.
3. Set the return quantity. An IMEI return needs the sold tags, and the tag count must match the quantity.
4. Click Return product.
5. Optional: turn on return money, enter cash, and choose an account. Money not handed back stays as customer advance. A walk-in return must refund the refundable cash.
6. Click Save return. Stock goes back. Returned quantity cannot be more than the quantity still out on that line.
A user can:
1. Search a return by sale date, invoice no, customer, or IMEI.
2. Open the customer from the customer name.
3. Delete a return. A later return on the same sale cannot be skipped. The panel says Cannot delete: a later return exists for this sale. If returned stock has been sold, the panel says Cannot delete: returned stock has been sold.
Newest sale date shows first. Sales → Return list opens this page with that invoice number filled in.
A user can ask:
- Returns কী?
- Returns কোথায়?
- Returns কেন লাগে?
- Returns পেজে কী কী আছে?
- রিটার্ন কীভাবে করব?
- রিটার্নের তালিকা কীভাবে দেখব?
- ইনভয়েস নম্বর দিয়ে রিটার্ন কীভাবে খুঁজব?
- রিটার্নের টাকা কীভাবে ফেরত দেব?
- IMEI পণ্য কীভাবে রিটার্ন করব?
- রিটার্ন কীভাবে ডিলিট করব?
- Sales থেকে Return list কীভাবে খুলব?
TOPIC_RETURNS,
            'add-purchase' => <<<'TOPIC_ADD_PURCHASE'
What: Add purchase is the screen for buying stock from a supplier.
Why: This is where a purchase bill is made. Stock goes up, the supplier bill is saved, and cash leaves the chosen account.
Where: Open Sale & Purchase → Add purchase. The page link is ADD_PURCHASE_PATH. Add purchase needs the Add purchase permission.
How to go: Open Sale & Purchase → Add purchase, or use [ক্রয় যোগ খুলুন](ADD_PURCHASE_PATH).
What is on the page:
1. Supplier select, Add Supplier, Purchase date, Product search.
2. Purchase lines: Product, Rate, Qty, Sub Total, remove. An IMEI line uses tag count as quantity. IMEI tags are added on the line.
3. Grand Total and Payment.
4. Payment modal: Paying Items, Total Payable, Still to pay, Pay full bill, Note, Pay from accounts, Fill due, Add another account, Supplier wallet when the supplier has advance, Cancel, Purchase.
How to buy:
1. Open Add purchase.
2. Choose a supplier. Add Supplier can create a new supplier.
3. Set the purchase date.
4. Search and add products. Set rate and quantity. For an IMEI product, enter the tags.
5. Click Payment.
6. Choose one or more enabled accounts and amounts. Supplier advance can be used. A due can stay unpaid.
7. Click Purchase. A saved purchase opens the purchase invoice. A failed check leaves the draft.
Purchase date must be a real date. Quantity cannot be more than 999999. An IMEI tag is 1 to 20 digits. A line can hold at most 500 tags. A tag that already exists is refused.
A user can ask:
- Add purchase কী?
- Add purchase কোথায়?
- Add purchase কেন লাগে?
- Add purchase পেজে কী কী আছে?
- ক্রয় কীভাবে যোগ করব?
- সাপ্লায়ার কীভাবে বেছে নেব বা নতুন সাপ্লায়ার যোগ করব?
- পণ্য কীভাবে ক্রয় লাইনে যোগ করব?
- IMEI পণ্য কীভাবে ক্রয় করব?
- একাধিক অ্যাকাউন্ট দিয়ে ক্রয়ের পেমেন্ট কীভাবে করব?
- সাপ্লায়ার অগ্রিম কীভাবে ব্যবহার করব?
- ক্রয়ের পর কোন পেজ খোলে?
- ক্রয়ে বাকি রাখা যায় কি?
TOPIC_ADD_PURCHASE,
            'manage-purchases' => <<<'TOPIC_MANAGE_PURCHASES'
What: Manage Purchases is the list of saved purchase bills. A new purchase is made on Add purchase, not on this page.
Why: The user can find a purchase, see payable paid and due, print, take due payment, edit, or delete a purchase.
Where: Open Sale & Purchase → Manage Purchases. The page link is MANAGE_PURCHASES_PATH. Manage Purchases needs the Manage Purchases permission.
How to go: Open Sale & Purchase → Manage Purchases, or use [ক্রয় ব্যবস্থাপনা খুলুন](MANAGE_PURCHASES_PATH). To make a new purchase, open Add purchase.
What is on the page:
1. Filters: Bill No, Start date, End date, Supplier, Product. IMEI filter shows only when Settings has IMEI on. A blank filter leaves the list unchanged.
2. Table columns: Bill No, Supplier, Purchase Date, Items, IMEI when Settings has IMEI on, Payable, Paid, Due.
3. Under the table: Total Payable, Total Paid, Total Due for the filtered bills. A second row sums the current page when there is more than one page.
4. Export PDF downloads the current page.
5. Row Actions: Invoice, Add payment when due is above 0, Show report, Edit when the supplier is not the default, Delete.
A user can:
1. Search a bill by Bill No, date, supplier, product, or IMEI.
2. Open Invoice to print the purchase bill.
3. Add payment on a due bill. Cash and supplier advance can be used. Payment cannot be more than the due.
4. Open Show report to see Purchase Due and payments.
5. Edit a purchase. Edit is hidden when the supplier is the default, including opening stock.
6. Delete a purchase. Every line must still have full batch stock. If stock was used, the panel refuses the delete.
Newest date shows first. Default supplier name is not a link. Another supplier name opens the Suppliers list.
A user can ask:
- Manage Purchases কী?
- Manage Purchases কোথায়?
- Manage Purchases কেন লাগে?
- Manage Purchases পেজে কী কী আছে?
- ক্রয়ের তালিকা কীভাবে দেখব?
- বিল নম্বর দিয়ে ক্রয় কীভাবে খুঁজব?
- বাকি ক্রয়ে পেমেন্ট কীভাবে যোগ করব?
- ক্রয়ের ইনভয়েস কীভাবে প্রিন্ট করব?
- ক্রয় কীভাবে এডিট বা ডিলিট করব?
- ক্রয়ের মোট বাকি কোথায় দেখব?
- IMEI দিয়ে ক্রয় কীভাবে খুঁজব?
- পিডিএফ কীভাবে এক্সপোর্ট করব?
TOPIC_MANAGE_PURCHASES,
            'stock' => <<<'TOPIC_STOCK'
What: Stock is the list of product stock. It shows what was purchased, sold, damaged, returned, and what is still available.
Why: The user can see available quantity and stock value without opening each product.
Where: Open Sale & Purchase → Stock. The page link is STOCK_PATH. Stock needs the Stock permission.
How to go: Open Sale & Purchase → Stock, or use [স্টক খুলুন](STOCK_PATH).
What is on the page:
1. Filters: Select a product, Product code, Product name, Select category, Select brand. A blank filter leaves the list unchanged.
2. Table columns: Image, Product, Category, Price, Cost, Purchased, Sold, Damaged, Returned, Available stock, Sell value, Purchase value.
3. Export PDF downloads the current page.
4. View IMEI shows on a product with Has IMEI. The modal lists that product's unsold IMEI tags.
A user can:
1. Search stock by product, code, name, category, or brand.
2. Read available stock and sell or purchase value.
3. Open View IMEI to see unsold tags.
4. Export the current page as PDF.
Stock has no create or edit form. Quantity changes from purchase, sale, return, and damage.
A user can ask:
- Stock কী?
- Stock কোথায়?
- Stock কেন লাগে?
- Stock পেজে কী কী আছে?
- পণ্যের স্টক কীভাবে দেখব?
- পণ্যের কোড দিয়ে স্টক কীভাবে খুঁজব?
- ক্যাটাগরি বা ব্র্যান্ড দিয়ে স্টক কীভাবে ফিল্টার করব?
- Available stock কোথায় দেখব?
- IMEI স্টক কীভাবে দেখব?
- স্টক পিডিএফ কীভাবে এক্সপোর্ট করব?
TOPIC_STOCK,
            'damages' => <<<'TOPIC_DAMAGES'
What: Damages is the list of damaged stock. Create records a new damage.
Why: Damaged quantity leaves available stock, so it cannot be sold.
Where: Open Sale & Purchase → Damages. The page link is DAMAGES_PATH. Damages needs the Damages permission.
How to go: Open Sale & Purchase → Damages, or use [ক্ষতি খুলুন](DAMAGES_PATH).
What is on the page:
1. Create button.
2. Select a product filter. IMEI filter shows only when Settings has IMEI on. A blank filter leaves the list unchanged.
3. Table columns: Date, Product, Quantity, IMEI when Settings has IMEI on, Note.
4. Row action: Delete. Delete restores available stock.
How to record damage:
1. Open Damages → Create.
2. Choose a product. Available stock is shown.
3. Enter quantity. A product with a sub unit has main quantity and sub quantity. An IMEI product needs unsold tags, and quantity is the tag count.
4. Set the date. Note is optional.
5. Save. Quantity must be more than zero and cannot be more than available stock.
A user can:
1. Search damage by product or IMEI.
2. Create a damage.
3. Delete a damage to restore stock.
Newest date shows first. Damages has no edit page.
A user can ask:
- Damages কী?
- Damages কোথায়?
- Damages কেন লাগে?
- Damages পেজে কী কী আছে?
- ক্ষতি কীভাবে যোগ করব?
- IMEI পণ্যের ক্ষতি কীভাবে লিখব?
- ক্ষতির পরিমাণ স্টকের বেশি হলে কী হয়?
- ক্ষতি কীভাবে ডিলিট করব?
- পণ্য দিয়ে ক্ষতি কীভাবে খুঁজব?
TOPIC_DAMAGES,
            'units' => <<<'TOPIC_UNITS'
What: Units is the list of product units, such as Pices or a subunit conversion.
Why: A product needs a main unit. A subunit lets stock be counted in a smaller unit.
Where: Open Product Information → Units. The page link is UNITS_PATH. Units needs the Units permission.
How to go: Open Product Information → Units, or use [একক খুলুন](UNITS_PATH).
What is on the page:
1. Create button. Create opens as a modal.
2. Table columns: Unit name, Related To, Related Sign, Related By, Result.
3. Row action: Delete. The default unit Pices has no Delete.
How to create a unit:
1. Open Units → Create.
2. Enter Unit name.
3. For a subunit only: open Subunit, choose Related unit, operator *, and Related By.
4. Save.
A user can:
1. Search a unit by name.
2. Create a unit or a subunit.
3. Delete a unit that is not the default and is not used on a product.
The default unit cannot be deleted. A unit used on a product cannot be deleted. Units list has no Edit action.
A user can ask:
- Units কী?
- Units কোথায়?
- Units কেন লাগে?
- Units পেজে কী কী আছে?
- একক কীভাবে তৈরি করব?
- সাবইউনিট কীভাবে যোগ করব?
- ডিফল্ট একক ডিলিট করা যায় কি?
- একক কীভাবে ডিলিট করব?
TOPIC_UNITS,
            'products' => <<<'TOPIC_PRODUCTS'
What: Products is the list of shop products.
Why: POS, purchase, stock, and barcode all use these products.
Where: Open Product Information → Products. The page link is PRODUCTS_PATH. Products needs the Products permission.
How to go: Open Product Information → Products, or use [পণ্য খুলুন](PRODUCTS_PATH).
What is on the page:
1. Create button. Create opens a full page.
2. Filters: Product code, Product name, Category, Brand, Product details.
3. Table columns: Image, Code, Name, Category, Brand, Price, Cost, Details.
4. Export PDF downloads the current page.
5. Row actions: View, Edit, Delete.
How to add a product:
1. Open Products → Create.
2. Fill product name, code, category, brand. Code is 10 digits. Generate can make a new code.
3. Category and Brand can be created from Add Category or Add Brand next to the select.
4. Set units and opening stock on create only. Edit hides Units and stock.
5. Has IMEI shows only when Settings has IMEI on. An IMEI product uses the default unit, has no sub unit, and opening stock 0. IMEI tags are added later on Add purchase.
6. Set sale price and purchase cost, then Save.
A user can:
1. Search a product by code, name, category, brand, or details.
2. View product details.
3. Edit name, code, category, brand, details, image, and prices.
4. Delete a product that has no damage, sale, or purchase records, including opening stock.
A product with damage, sale, or purchase cannot be deleted.
A user can ask:
- Products কী?
- Products কোথায়?
- Products কেন লাগে?
- Products পেজে কী কী আছে?
- পণ্য কীভাবে যোগ করব?
- ওপেনিং স্টক কীভাবে দেব?
- পণ্যের কোড কীভাবে তৈরি করব?
- IMEI পণ্য কীভাবে তৈরি করব?
- পণ্য কীভাবে এডিট বা ডিলিট করব?
- ক্যাটাগরি বা ব্র্যান্ড দিয়ে পণ্য কীভাবে খুঁজব?
TOPIC_PRODUCTS,
            'categories' => <<<'TOPIC_CATEGORIES'
What: Categories is the list of product categories.
Why: Every product needs a category. POS and stock can filter by category.
Where: Open Product Information → Categories. The page link is CATEGORIES_PATH. Categories needs the Categories permission.
How to go: Open Product Information → Categories, or use [ক্যাটাগরি খুলুন](CATEGORIES_PATH).
What is on the page:
1. Create button. Create opens as a modal.
2. Table columns: Name, Products count, Image.
3. Row Actions: Edit, Delete.
How to create a category:
1. Open Categories → Create.
2. Enter Name, save.
Or on product create: Category select → Add Category.
A user can:
1. Search a category by name.
2. Create, edit, or delete a category.
A category used on a product cannot be deleted. The panel says Cannot delete: this category is used on a product.
A user can ask:
- Categories কী?
- Categories কোথায়?
- Categories কেন লাগে?
- Categories পেজে কী কী আছে?
- ক্যাটাগরি কীভাবে তৈরি করব?
- ক্যাটাগরি কীভাবে এডিট বা ডিলিট করব?
- পণ্য তৈরির সময় ক্যাটাগরি কীভাবে যোগ করব?
TOPIC_CATEGORIES,
            'brands' => <<<'TOPIC_BRANDS'
What: Brands is the list of product brands.
Why: A product can have a brand. Products and stock can filter by brand.
Where: Open Product Information → Brands. The page link is BRANDS_PATH. Brands needs the Brands permission.
How to go: Open Product Information → Brands, or use [ব্র্যান্ড খুলুন](BRANDS_PATH).
What is on the page:
1. Create button. Create opens as a modal.
2. Table columns: Name, Products count, Description, Brand logo.
3. Row Actions: Edit, Delete.
How to create a brand:
1. Open Brands → Create.
2. Enter Name, save.
Or on product create: Brand select → Add Brand.
A user can:
1. Search a brand by name.
2. Create, edit, or delete a brand.
A brand used on a product cannot be deleted. The panel says Cannot delete: this brand is used on a product.
A user can ask:
- Brands কী?
- Brands কোথায়?
- Brands কেন লাগে?
- Brands পেজে কী কী আছে?
- ব্র্যান্ড কীভাবে তৈরি করব?
- ব্র্যান্ড কীভাবে এডিট বা ডিলিট করব?
- পণ্য তৈরির সময় ব্র্যান্ড কীভাবে যোগ করব?
TOPIC_BRANDS,
            'print-barcode' => <<<'TOPIC_PRINT_BARCODE'
What: Print Barcode is the page for printing product barcode labels.
Why: The shop can print labels from the product code for scanning on POS.
Where: Open Product Information → Print Barcode. The page link is PRINT_BARCODE_PATH. Print Barcode needs the Print Barcode permission.
How to go: Open Product Information → Print Barcode, or use [বারকোড প্রিন্ট খুলুন](PRINT_BARCODE_PATH).
What is on the page:
1. Paper size: sheet layouts from 10 to 40 per sheet, or a sticker size.
2. Label design: Product name, Barcode, Barcode number, Price. Barcode height 16 to 80. Font size 8 to 24.
3. Product search: Scan or search by code or name.
4. Selected products: Product name, Code, Quantity. Quantity is 1 to 100.
5. Reset and Print. Preview shows the labels. The sheet shows the first 40 labels.
How to print:
1. Open Print Barcode.
2. Choose paper size and label design.
3. Search or scan a product and add it.
4. Set quantity.
5. Click Print. A new tab opens and prints every label.
A user can:
1. Add one or more products.
2. Change quantity, paper, and what the label shows.
3. Reset the list.
4. Print.
Warehouse, batch, expiry, and font family are not on this page.
A user can ask:
- Print Barcode কী?
- Print Barcode কোথায়?
- Print Barcode কেন লাগে?
- Print Barcode পেজে কী কী আছে?
- বারকোড কীভাবে প্রিন্ট করব?
- লেবেলে নাম বা দাম কীভাবে দেখাব বা লুকাব?
- স্টিকার সাইজ কীভাবে বেছে নেব?
- এক পণ্যের অনেক লেবেল কীভাবে প্রিন্ট করব?
TOPIC_PRINT_BARCODE,
            'customers' => <<<'TOPIC_CUSTOMERS'
What: Customers is the list of shop customers. Walk-in is left out of this list.
Why: Sales, due, wallet, ledger, and SMS use these customers.
Where: Open People → Customers. The page link is CUSTOMERS_PATH. Customers needs the Customers permission.
How to go: Open People → Customers, or use [কাস্টমার খুলুন](CUSTOMERS_PATH).
What is on the page:
1. Create button. Create opens a full page.
2. Customer filter.
3. Table columns: Name, Email, Phone, Address, Receivable, Paid, Sale Due, Wallet Balance, Total Due. Empty email, phone, and address show —.
4. Under the table: Total due for the filtered customers.
5. Export PDF.
6. Row Actions: Ledger, Manage wallet, Edit, Delete.
How to add a customer:
1. Open Customers → Create.
2. Fill name. Email, phone, address, and note are optional.
3. Opening receivable is previous due. Opening payable is advance. Both are create only.
4. Save.
A user can:
1. Search or filter a customer.
2. Open Ledger for that customer.
3. Manage wallet: Cash receive — কাস্টমার দেবে, or Cash pay — দোকান দেবে. Amount above 0 needs an account. Cash receive first pays unpaid sales, oldest first. Leftover goes to the wallet.
4. Edit name and contact. Opening balances are hidden on edit.
5. Delete a customer with no sale, ledger, or money record. Walk-in cannot be edited or deleted.
Wallet: বাকি means the customer owes the shop. অগ্রিম means the shop owes the customer.
A user can ask:
- Customers কী?
- Customers কোথায়?
- Customers কেন লাগে?
- Customers পেজে কী কী আছে?
- কাস্টমার কীভাবে যোগ করব?
- কাস্টমারের বাকি বা অগ্রিম কীভাবে দেখব?
- ওয়ালেট কীভাবে পরিচালনা করব?
- কাস্টমার খতিয়ান কীভাবে খুলব?
- কাস্টমার কীভাবে এডিট বা ডিলিট করব?
TOPIC_CUSTOMERS,
            'suppliers' => <<<'TOPIC_SUPPLIERS'
What: Suppliers is the list of shop suppliers. The default supplier is left out of this list.
Why: Purchases, due, wallet, and ledger use these suppliers.
Where: Open People → Suppliers. The page link is SUPPLIERS_PATH. Suppliers needs the Suppliers permission.
How to go: Open People → Suppliers, or use [সাপ্লায়ার খুলুন](SUPPLIERS_PATH).
What is on the page:
1. Create button. Create opens a full page.
2. Supplier filter.
3. Table columns: Name, Email, Phone, Address, Payable, Paid, Purchase Due, Wallet Balance, Total Due.
4. Under the table: Total due for the filtered suppliers.
5. Export PDF.
6. Row Actions: Ledger, Manage wallet, Edit, Delete.
How to add a supplier:
1. Open Suppliers → Create.
2. Fill name. Email, phone, address, and note are optional.
3. Opening payable is previous due. Opening receivable is advance. Both are create only.
4. Save.
A user can:
1. Search or filter a supplier.
2. Open Ledger for that supplier.
3. Manage wallet: Cash receive — সাপ্লায়ার দেবে, or Cash pay — দোকান দেবে. Cash pay first pays unpaid purchases, oldest first. Leftover goes to the wallet.
4. Edit name and contact.
5. Delete a supplier with no money record. The default supplier cannot be edited or deleted from this list.
Wallet: বাকি means the shop owes the supplier. অগ্রিম means the supplier owes the shop.
A user can ask:
- Suppliers কী?
- Suppliers কোথায়?
- Suppliers কেন লাগে?
- Suppliers পেজে কী কী আছে?
- সাপ্লায়ার কীভাবে যোগ করব?
- সাপ্লায়ারের বাকি কীভাবে দেখব?
- সাপ্লায়ার ওয়ালেট কীভাবে পরিচালনা করব?
- সাপ্লায়ার খতিয়ান কীভাবে খুলব?
- সাপ্লায়ার কীভাবে এডিট বা ডিলিট করব?
TOPIC_SUPPLIERS,
            'customer-ledger' => <<<'TOPIC_CUSTOMER_LEDGER'
What: Customer ledger is the customer statement.
Why: The user can see each sale, payment, return, and wallet movement for one customer.
Where: Open People → Customer ledger. The page link is CUSTOMER_LEDGER_PATH. Customer ledger needs the Customer ledger permission.
How to go: Open People → Customer ledger, or use [কাস্টমার খতিয়ান খুলুন](CUSTOMER_LEDGER_PATH). Customers → Ledger also opens this page with that customer selected.
What is on the page:
1. Customer filter. The page shows no rows until a customer is selected.
2. Table columns: Customer, Date, Particulars, Debit, Credit, Balance.
Rows are ordered by date then id. Balance positive is বাকি. Balance negative is অগ্রিম.
A user can ask:
- Customer ledger কী?
- Customer ledger কোথায়?
- Customer ledger কেন লাগে?
- Customer ledger পেজে কী কী আছে?
- কাস্টমারের খতিয়ান কীভাবে দেখব?
- খতিয়ান খালি কেন দেখাচ্ছে?
TOPIC_CUSTOMER_LEDGER,
            'supplier-ledger' => <<<'TOPIC_SUPPLIER_LEDGER'
What: Supplier ledger is the supplier statement.
Why: The user can see each purchase, payment, receipt, and wallet movement for one supplier.
Where: Open People → Supplier ledger. The page link is SUPPLIER_LEDGER_PATH. Supplier ledger needs the Supplier ledger permission.
How to go: Open People → Supplier ledger, or use [সাপ্লায়ার খতিয়ান খুলুন](SUPPLIER_LEDGER_PATH). Suppliers → Ledger also opens this page with that supplier selected.
What is on the page:
1. Supplier filter. The page shows no rows until a supplier is selected.
2. Table columns: Supplier, Date, Particulars, Debit, Credit, Balance.
Rows are ordered by date then id. Balance positive is বাকি. Balance negative is অগ্রিম.
A user can ask:
- Supplier ledger কী?
- Supplier ledger কোথায়?
- Supplier ledger কেন লাগে?
- Supplier ledger পেজে কী কী আছে?
- সাপ্লায়ারের খতিয়ান কীভাবে দেখব?
- খতিয়ান খালি কেন দেখাচ্ছে?
TOPIC_SUPPLIER_LEDGER,
            'expense-categories' => <<<'TOPIC_EXPENSE_CATEGORIES'
What: Expense Categories is the list of expense types, such as rent.
Why: Every expense needs a category.
Where: Open Expenses → Expense Categories. The page link is EXPENSE_CATEGORIES_PATH.
How to go: Open Expenses → Expense Categories, or use [খরচের ক্যাটাগরি খুলুন](EXPENSE_CATEGORIES_PATH).
What is on the page:
1. Create button. Create opens as a modal.
2. Table columns: Name, Total amount.
3. Row Actions: Edit, Delete.
How to create: Expense Categories → Create → Name → Save.
A category used on an expense cannot be deleted. The panel says Cannot delete: this expense category is used on an expense.
A user can ask:
- Expense Categories কী?
- Expense Categories কোথায়?
- Expense Categories কেন লাগে?
- খরচের ক্যাটাগরি কীভাবে তৈরি করব?
- খরচের ক্যাটাগরি কীভাবে এডিট বা ডিলিট করব?
TOPIC_EXPENSE_CATEGORIES,
            'expenses' => <<<'TOPIC_EXPENSES'
What: Expenses is the list of shop expenses.
Why: An expense takes cash out of an account and lowers profit.
Where: Open Expenses → Expenses. The page link is EXPENSES_PATH.
How to go: Open Expenses → Expenses, or use [খরচ খুলুন](EXPENSES_PATH).
What is on the page:
1. Create button. Create opens a full page.
2. Filters: Category, Account, Start date, End date.
3. Table columns: Date, Expense, Category, Account, Amount. Note is hidden until shown.
4. Row Actions: Delete. There is no Edit on the list.
How to add an expense:
1. Open Expenses → Create.
2. Fill expense name, date, category, and amount. Date cannot be after today.
3. Choose an enabled account. Cash leaves that account when saved.
4. Note is optional. Save.
Delete restores the account balance.
A user can ask:
- Expenses কী?
- Expenses কোথায়?
- Expenses কেন লাগে?
- Expenses পেজে কী কী আছে?
- খরচ কীভাবে যোগ করব?
- খরচ কোন অ্যাকাউন্ট থেকে কাটে?
- খরচ কীভাবে ডিলিট করব?
- তারিখ বা ক্যাটাগরি দিয়ে খরচ কীভাবে খুঁজব?
TOPIC_EXPENSES,
            'promotional-sms' => <<<'TOPIC_PROMOTIONAL_SMS'
What: Promotional SMS sends a message to customers who have a phone number.
Why: The shop can message many customers at once. Each send uses SMS balance.
Where: Open Promotion → Promotional SMS. The page link is PROMOTIONAL_SMS_PATH.
How to go: Open Promotion → Promotional SMS, or use [প্রমোশনাল এসএমএস খুলুন](PROMOTIONAL_SMS_PATH).
What is on the page:
1. Available SMS.
2. Customers multi-select. Only customers with a phone. Walk-in is left out.
3. SMS body, max 500 characters. Emoji is not allowed.
4. SMS needed.
5. Select all customers, and Send SMS.
How to send:
1. Open Promotional SMS.
2. Choose customers, or select all.
3. Write the message.
4. Click Send SMS.
Not enough SMS balance, no phone, or SMS not configured will stop the send.
A user can ask:
- Promotional SMS কী?
- Promotional SMS কোথায়?
- Promotional SMS কেন লাগে?
- Promotional SMS পেজে কী কী আছে?
- প্রমোশনাল এসএমএস কীভাবে পাঠাব?
- সব কাস্টমারকে কীভাবে বেছে নেব?
- এসএমএস ব্যালেন্স কোথায় দেখব?
- ইমোজি দেওয়া যায় কি?
TOPIC_PROMOTIONAL_SMS,
            'sms-history' => <<<'TOPIC_SMS_HISTORY'
What: SMS history is the list of sent SMS.
Why: The user can see who received a message and when.
Where: Open Promotion → SMS history. The page link is SMS_HISTORY_PATH.
How to go: Open Promotion → SMS history, or use [এসএমএস ইতিহাস খুলুন](SMS_HISTORY_PATH).
What is on the page:
1. Filters: Start date, End date, Customer.
2. Table columns: Sent at, Customer, Phone, SMS parts, Message.
Newest send shows first. There is no delete or resend on this page.
A user can ask:
- SMS history কী?
- SMS history কোথায়?
- SMS history কেন লাগে?
- SMS history পেজে কী কী আছে?
- পাঠানো এসএমএস কীভাবে দেখব?
- এক কাস্টমারের এসএমএস কীভাবে খুঁজব?
TOPIC_SMS_HISTORY,
            'profit-loss-report' => <<<'TOPIC_PROFIT_LOSS_REPORT'
What: Profit & Loss Report is the month-by-month profit list.
Why: The user can see sales, cost of goods sold, gross profit, expenses, and net profit for each month.
Where: Open Reports → Profit & Loss Report. The page link is PROFIT_LOSS_PATH.
How to go: Open Reports → Profit & Loss Report, or use [লাভ-ক্ষতি রিপোর্ট খুলুন](PROFIT_LOSS_PATH).
What is on the page:
1. Filters above the table: Start month, End month. Default is January of this year through this month.
2. Columns: Month, Sales, Cost of Goods Sold, Gross Profit, Expenses, Net Profit.
Sales is receivable minus product returned. Gross profit is already net of returns and purchase cost. Net profit is gross profit minus expenses. End month must be on or after start month. At most 60 months. This page has no create, edit, or delete.
How to read a month range:
1. Open Reports → Profit & Loss Report.
2. Choose Start month and End month.
3. Read each month row.
A user can ask:
- Profit & Loss Report কী?
- Profit & Loss Report কোথায়?
- Profit & Loss Report কেন লাগে?
- Profit & Loss Report পেজে কী কী আছে?
- মাসের লাভ-ক্ষতি কীভাবে দেখব?
- নিট লাভ কীভাবে হিসাব হয়?
- কত মাস পর্যন্ত দেখা যায়?
TOPIC_PROFIT_LOSS_REPORT,
            'today-report' => <<<'TOPIC_TODAY_REPORT'
What: Today Report is today's shop summary.
Why: The user can see today's sale, purchase cost, expense, and sell profit in one place.
Where: Open Reports → Today Report. The page link is TODAY_REPORT_PATH.
How to go: Open Reports → Today Report, or use [আজকের রিপোর্ট খুলুন](TODAY_REPORT_PATH).
What is on the page:
1. Four boxes: Sale Amount, Purchase Cost, Expense, Sell Profit.
2. Top sale product: Product name, Quantity, Sale amount.
3. Expense: Expense, Category, Amount.
4. Pay to supplier: Supplier, Payment date, Amount.
5. Receive from customer: Customer, Payment date, Amount.
Sale Amount is receivable minus product returned. This page always shows today. There is no date filter, create, edit, or delete.
How to read today:
1. Open Reports → Today Report.
2. Read the four boxes, then the four tables.
A user can ask:
- Today Report কী?
- Today Report কোথায়?
- Today Report কেন লাগে?
- Today Report পেজে কী কী আছে?
- আজকের বিক্রয় কীভাবে দেখব?
- আজকের খরচ কোথায় দেখব?
- আজকের লাভ কোথায় দেখব?
TOPIC_TODAY_REPORT,
            'current-month-report' => <<<'TOPIC_CURRENT_MONTH_REPORT'
What: Current Month Report is this month's shop summary.
Why: The user can see this month's sale, purchase cost, expense, and sell profit in one place.
Where: Open Reports → Current Month Report. The page link is CURRENT_MONTH_REPORT_PATH.
How to go: Open Reports → Current Month Report, or use [চলতি মাসের রিপোর্ট খুলুন](CURRENT_MONTH_REPORT_PATH).
What is on the page:
1. Four boxes: Sale Amount, Purchase Cost, Expense, Sell Profit.
2. Top sale product: Product name, Quantity, Sale amount.
3. Expense: Expense, Category, Amount.
4. Pay to supplier: Supplier, Payment date, Amount.
5. Receive from customer: Customer, Payment date, Amount.
The title shows the current month. There is no date filter, create, edit, or delete.
How to read this month:
1. Open Reports → Current Month Report.
2. Read the four boxes, then the four tables.
A user can ask:
- Current Month Report কী?
- Current Month Report কোথায়?
- Current Month Report কেন লাগে?
- Current Month Report পেজে কী কী আছে?
- এই মাসের বিক্রয় কীভাবে দেখব?
- এই মাসের খরচ কোথায় দেখব?
- এই মাসের লাভ কোথায় দেখব?
TOPIC_CURRENT_MONTH_REPORT,
            'summary-report' => <<<'TOPIC_SUMMARY_REPORT'
What: Summary Report is a month-range shop summary.
Why: The user can see sale, purchase cost, expense, and sell profit for a chosen month range.
Where: Open Reports → Summary Report. The page link is SUMMARY_REPORT_PATH.
How to go: Open Reports → Summary Report, or use [সারাংশ রিপোর্ট খুলুন](SUMMARY_REPORT_PATH).
What is on the page:
1. Start month and End month. Default is January through this month.
2. Four boxes: Sale Amount, Purchase Cost, Expense, Sell Profit.
3. Top sale product, Expense, Pay to supplier, and Receive from customer for that range.
End month must be on or after start month. At most 60 months. A later month than this month cannot be chosen. This page has no create, edit, or delete.
How to read a month range:
1. Open Reports → Summary Report.
2. Choose Start month and End month.
3. Read the four boxes, then the four tables.
A user can ask:
- Summary Report কী?
- Summary Report কোথায়?
- Summary Report কেন লাগে?
- Summary Report পেজে কী কী আছে?
- কয়েক মাসের সারাংশ কীভাবে দেখব?
- শুরুর মাস ও শেষ মাস কীভাবে বদলাব?
- ৬০ মাসের বেশি দেখা যায় কি?
TOPIC_SUMMARY_REPORT,
            'daily-report' => <<<'TOPIC_DAILY_REPORT'
What: Daily Report is a day-by-day shop list.
Why: The user can see each day's sale, purchase, expense, return, and profit.
Where: Open Reports → Daily Report. The page link is DAILY_REPORT_PATH.
How to go: Open Reports → Daily Report, or use [দৈনিক রিপোর্ট খুলুন](DAILY_REPORT_PATH).
What is on the page:
1. Filters above the table: Start date, End date. Default is the first day of this month through today.
2. Columns: Date, Sell amount, Purchase amount, Expenses, Returned, Sell/Gross profit, Net profit.
Sell amount is receivable minus product returned. Returned groups return totals by sale invoice date and is shown for information. Net profit is sell/gross profit minus expenses. Returned is not subtracted again. End date must be on or after start date. At most 60 months. This page has no create, edit, or delete.
How to read a date range:
1. Open Reports → Daily Report.
2. Choose Start date and End date.
3. Read each day row.
A user can ask:
- Daily Report কী?
- Daily Report কোথায়?
- Daily Report কেন লাগে?
- Daily Report পেজে কী কী আছে?
- দিনভিত্তিক রিপোর্ট কীভাবে দেখব?
- Returned কলাম কী দেখায়?
- নিট লাভ কীভাবে হিসাব হয়?
TOPIC_DAILY_REPORT,
            'customer-due-report' => <<<'TOPIC_CUSTOMER_DUE_REPORT'
What: Customer Due Report is the list of customers who still owe the shop.
Why: The user can see invoice due, wallet due, and total due in one list.
Where: Open Reports → Customer Due Report. The page link is CUSTOMER_DUE_REPORT_PATH.
How to go: Open Reports → Customer Due Report, or use [কাস্টমার বকেয়া রিপোর্ট খুলুন](CUSTOMER_DUE_REPORT_PATH).
What is on the page:
1. Table columns: Name, Email, Phone, Address, Invoice due, Direct due, Total due.
Name, email, phone, and address are searchable. The walk-in customer is left out. Invoice due is unpaid sale due. Direct due is wallet বাকি. Total due is sale due plus wallet only when that wallet is বাকি. This page has no create, edit, payment, or delete.
How to find a due customer:
1. Open Reports → Customer Due Report.
2. Search by name, phone, email, or address.
3. Read Invoice due, Direct due, and Total due.
A user can ask:
- Customer Due Report কী?
- Customer Due Report কোথায়?
- Customer Due Report কেন লাগে?
- Customer Due Report পেজে কী কী আছে?
- কোন কাস্টমারের বাকি আছে কীভাবে দেখব?
- Invoice due আর Direct due কী?
- ওয়াক-ইন কাস্টমার এই তালিকায় আছে কি?
TOPIC_CUSTOMER_DUE_REPORT,
            'supplier-due-report' => <<<'TOPIC_SUPPLIER_DUE_REPORT'
What: Supplier Due Report is the list of suppliers the shop still owes.
Why: The user can see invoice due, wallet due, and total due in one list.
Where: Open Reports → Supplier Due Report. The page link is SUPPLIER_DUE_REPORT_PATH.
How to go: Open Reports → Supplier Due Report, or use [সাপ্লায়ার বকেয়া রিপোর্ট খুলুন](SUPPLIER_DUE_REPORT_PATH).
What is on the page:
1. Table columns: Name, Email, Phone, Address, Invoice due, Direct due, Total due.
Name, email, phone, and address are searchable. The default supplier is left out. Invoice due is unpaid purchase due. Direct due is wallet বাকি. Total due is purchase due plus wallet only when that wallet is বাকি. This page has no create, edit, payment, or delete.
How to find a due supplier:
1. Open Reports → Supplier Due Report.
2. Search by name, phone, email, or address.
3. Read Invoice due, Direct due, and Total due.
A user can ask:
- Supplier Due Report কী?
- Supplier Due Report কোথায়?
- Supplier Due Report কেন লাগে?
- Supplier Due Report পেজে কী কী আছে?
- কোন সাপ্লায়ারের বাকি আছে কীভাবে দেখব?
- Invoice due আর Direct due কী?
- ডিফল্ট সাপ্লায়ার এই তালিকায় আছে কি?
TOPIC_SUPPLIER_DUE_REPORT,
            'low-stock-report' => <<<'TOPIC_LOW_STOCK_REPORT'
What: Low Stock Report is the list of products whose available stock is at or below the shop low stock quantity.
Why: The user can see which products need restocking.
Where: Open Reports → Low Stock Report. The page link is LOW_STOCK_REPORT_PATH.
How to go: Open Reports → Low Stock Report, or use [স্বল্প স্টক রিপোর্ট খুলুন](LOW_STOCK_REPORT_PATH).
What is on the page:
1. Table columns: Image, Product name, Category, Price, Sale, Purchases, Available stock, Sell value.
Product name shows the code under the name. Name and code are searchable. The low stock quantity is set on Settings. This page has no create, edit, or delete.
How to see low stock:
1. Open Reports → Low Stock Report.
2. Search by product name or code if needed.
3. Read Available stock.
To change the limit, open Settings, set Low stock quantity, then Save.
A user can ask:
- Low Stock Report কী?
- Low Stock Report কোথায়?
- Low Stock Report কেন লাগে?
- Low Stock Report পেজে কী কী আছে?
- কম স্টকের পণ্য কীভাবে দেখব?
- স্বল্প স্টকের সীমা কোথায় বদলাব?
- পণ্যের কোড দিয়ে কীভাবে খুঁজব?
TOPIC_LOW_STOCK_REPORT,
            'top-customers' => <<<'TOPIC_TOP_CUSTOMERS'
What: Top Customers is the list of customers ranked by sale amount.
Why: The user can see who bought the most in a date range.
Where: Open Reports → Top Customers. The page link is TOP_CUSTOMERS_REPORT_PATH.
How to go: Open Reports → Top Customers, or use [শীর্ষ কাস্টমার খুলুন](TOP_CUSTOMERS_REPORT_PATH).
What is on the page:
1. Filters above the table: Start date, End date. Default is this month.
2. Columns: Name, Email, Phone, Address, Total sell.
The list is sorted by Total sell, highest first. Total sell is receivable minus product returned. The walk-in customer is left out. Name, email, phone, and address are searchable. This page has no create, edit, or delete.
How to see top customers:
1. Open Reports → Top Customers.
2. Choose Start date and End date.
3. Read Total sell.
A user can ask:
- Top Customers কী?
- Top Customers কোথায়?
- Top Customers কেন লাগে?
- Top Customers পেজে কী কী আছে?
- সবচেয়ে বেশি কিনেছেন কোন কাস্টমার কীভাবে দেখব?
- তারিখ কীভাবে বদলাব?
- ওয়াক-ইন কাস্টমার এই তালিকায় আছে কি?
TOPIC_TOP_CUSTOMERS,
            'top-products' => <<<'TOPIC_TOP_PRODUCTS'
What: Top Products is the list of products ranked by sold quantity in a date range.
Why: The user can see which products sold the most in that period.
Where: Open Reports → Top Products. The page link is TOP_PRODUCTS_REPORT_PATH.
How to go: Open Reports → Top Products, or use [শীর্ষ পণ্য খুলুন](TOP_PRODUCTS_REPORT_PATH).
What is on the page:
1. Filters above the table: Start date, End date. Default is this month.
2. Columns: Name, Code, Sold quantity.
The list is sorted by Sold quantity, highest first. Sold quantity subtracts returns on sales in that period. Name and code are searchable. This page has no create, edit, or delete.
How to see top products:
1. Open Reports → Top Products.
2. Choose Start date and End date.
3. Read Sold quantity.
A user can ask:
- Top Products কী?
- Top Products কোথায়?
- Top Products কেন লাগে?
- Top Products পেজে কী কী আছে?
- কোন পণ্য বেশি বিক্রি হয়েছে কীভাবে দেখব?
- তারিখ কীভাবে বদলাব?
- রিটার্ন কি বিক্রিত পরিমাণ থেকে বাদ যায়?
TOPIC_TOP_PRODUCTS,
            'top-products-all-time' => <<<'TOPIC_TOP_PRODUCTS_ALL_TIME'
What: Top Products (All Time) is the list of products ranked by sold quantity for all sales.
Why: The user can see which products sold the most since the shop started.
Where: Open Reports → Top Products (All Time). The page link is TOP_PRODUCTS_ALL_TIME_REPORT_PATH.
How to go: Open Reports → Top Products (All Time), or use [শীর্ষ পণ্য (সর্বকাল) খুলুন](TOP_PRODUCTS_ALL_TIME_REPORT_PATH).
What is on the page:
1. Columns: Name, Code, Sold quantity.
The list is sorted by Sold quantity, highest first. Sold quantity subtracts all returns. Name and code are searchable. There is no date filter, create, edit, or delete.
How to see all-time top products:
1. Open Reports → Top Products (All Time).
2. Read Sold quantity.
A user can ask:
- Top Products (All Time) কী?
- Top Products (All Time) কোথায়?
- Top Products (All Time) কেন লাগে?
- Top Products (All Time) পেজে কী কী আছে?
- সর্বকালের সবচেয়ে বেশি বিক্রি পণ্য কীভাবে দেখব?
- Top Products আর Top Products (All Time) এর পার্থক্য কী?
- তারিখ ফিল্টার আছে কি?
TOPIC_TOP_PRODUCTS_ALL_TIME,
            'category-wise-report' => <<<'TOPIC_CATEGORY_WISE_REPORT'
What: Category-wise Report is the all-time sale and purchase total for each category.
Why: The user can see which category sold, which was purchased, and the profit.
Where: Open Reports → Category-wise Report. The page link is CATEGORY_WISE_REPORT_PATH.
How to go: Open Reports → Category-wise Report, or use [ক্যাটাগরিভিত্তিক রিপোর্ট খুলুন](CATEGORY_WISE_REPORT_PATH).
What is on the page:
1. Columns: Category name, Total sales quantity, Total purchase quantity, Total sales amount, Total purchase amount, Profit.
Category name is searchable. Sales quantity and sales amount subtract returns. Profit is sales amount minus the purchase cost of those sales. There is no date filter, create, edit, or delete.
How to read a category:
1. Open Reports → Category-wise Report.
2. Search the category name if needed.
3. Read sales, purchase, and Profit.
A user can ask:
- Category-wise Report কী?
- Category-wise Report কোথায়?
- Category-wise Report কেন লাগে?
- Category-wise Report পেজে কী কী আছে?
- কোন ক্যাটাগরি বেশি বিক্রি হয়েছে কীভাবে দেখব?
- ক্যাটাগরির লাভ কীভাবে দেখব?
- তারিখ ফিল্টার আছে কি?
TOPIC_CATEGORY_WISE_REPORT,
            'purchase-report' => <<<'TOPIC_PURCHASE_REPORT'
What: Purchase Report is the list of purchase lines in a date range.
Why: The user can see which product was bought, in what quantity, and at what rate.
Where: Open Reports → Purchase Report. The page link is PURCHASES_REPORT_PATH.
How to go: Open Reports → Purchase Report, or use [ক্রয় রিপোর্ট খুলুন](PURCHASES_REPORT_PATH).
What is on the page:
1. Filters above the table: Start date, End date. Default is this month.
2. Columns: Date, Purchase no, Product name, Quantity, Unit price, Subtotal.
Product name is searchable. Each row is one purchase line. This page has no create, edit, payment, or delete. To manage a bill, open Manage Purchases.
How to see purchase lines:
1. Open Reports → Purchase Report.
2. Choose Start date and End date.
3. Search a product name if needed.
A user can ask:
- Purchase Report কী?
- Purchase Report কোথায়?
- Purchase Report কেন লাগে?
- Purchase Report পেজে কী কী আছে?
- কোন পণ্য কত দামে কেনা হয়েছে কীভাবে দেখব?
- তারিখ কীভাবে বদলাব?
- বিল ব্যবস্থাপনা কোথায় করব?
TOPIC_PURCHASE_REPORT,
            'roles' => <<<'TOPIC_ROLES'
What: Roles is the list of shop roles and the pages, widgets, and resources each role may open.
Why: A shop user without owner only reaches what that role allows.
Where: Open Setting & Customize → Roles. The page link is ROLES_PATH. Create opens ROLES_PATH/create. Edit opens from the row.
How to go: Open Setting & Customize → Roles, or use [রোল খুলুন](ROLES_PATH).
What is on the page:
1. Role list. The owner role is left out. A direct link to owner is refused.
2. Create and Edit: Role name, then permission checkboxes for Pages, Widgets, and Resources. Resource checkboxes are View Any, View, Create, Update, and Delete. The Pages list includes POS.
Guard Name is hidden. Creating a role stores that shop. The owner role cannot be renamed or deleted. A user who has owner keeps full access in that shop.
How to create:
1. Open Setting & Customize → Roles.
2. Click Create.
3. Enter the role name.
4. Tick the pages, widgets, and resource actions that role may use.
5. Click Save.
How to edit: on the role row click Edit, change the name or permissions, then Save.
How to delete: on the role row click Delete. The owner role has no Delete.
A user can ask:
- Roles কী?
- Roles কোথায়?
- Roles কেন লাগে?
- Roles পেজে কী কী আছে?
- নতুন রোল কীভাবে তৈরি করব?
- রোলের অনুমতি কীভাবে বদলাব?
- owner রোল কেন তালিকায় নেই?
- স্টাফকে কোন পেজ দেখানো যায় কীভাবে ঠিক করব?
TOPIC_ROLES,
            'staff' => <<<'TOPIC_STAFF'
What: Staff is the list of shop users. Each staff user has one role from that shop.
Why: The shop can add cashiers or other users without giving them owner access.
Where: Open Setting & Customize → Staff. The page link is STAFF_PATH. Create opens STAFF_PATH/create. Edit opens from the row.
How to go: Open Setting & Customize → Staff, or use [স্টাফ খুলুন](STAFF_PATH).
What is on the page:
1. Table columns: Name, Email address, Role. Name and email are searchable.
2. Create and Edit: Name, Email address, Password, Role.
Password is required on create and at least 8 characters. On edit, leave password blank to keep the current password. The owner role cannot be assigned. The shop admin cannot be edited or deleted from this list. A user cannot delete their own row.
How to create:
1. Open Setting & Customize → Staff.
2. Click Create.
3. Enter Name, Email address, and Password.
4. Choose a Role. Create a role first on Roles if the list is empty.
5. Click Save.
How to edit: on the staff row click Edit, change the fields, then Save.
How to delete: on the staff row click Delete. The shop admin has no Delete.
A user can ask:
- Staff কী?
- Staff কোথায়?
- Staff কেন লাগে?
- Staff পেজে কী কী আছে?
- নতুন স্টাফ কীভাবে যোগ করব?
- স্টাফের রোল কীভাবে বদলাব?
- পাসওয়ার্ড কীভাবে বদলাব?
- দোকানের অ্যাডমিন কেন এডিট হয় না?
TOPIC_STAFF,
            'login-history' => <<<'TOPIC_LOGIN_HISTORY'
What: Login history is the list of shop login and logout records.
Why: The user can see who opened the panel, from which browser and device, and when.
Where: Open Setting & Customize → Login history. The page link is LOGIN_HISTORY_PATH.
How to go: Open Setting & Customize → Login history, or use [লগইন ইতিহাস খুলুন](LOGIN_HISTORY_PATH).
What is on the page:
1. Filters above the table: Start date, End date, Status. Status is Login or Logout.
2. Table columns: Time, User, Browser, Device.
Newest time shows first. Browser and Device are searchable. A blank filter leaves the list unchanged. A superadmin impersonating a shop does not add a login or logout row for that shop. This page has no create, edit, or delete.
How to find a login:
1. Open Setting & Customize → Login history.
2. Choose Start date, End date, or Status if needed.
3. Search browser or device if needed.
A user can ask:
- Login history কী?
- Login history কোথায়?
- Login history কেন লাগে?
- Login history পেজে কী কী আছে?
- কে কখন লগইন করেছে কীভাবে দেখব?
- শুধু লগআউট কীভাবে দেখব?
- তারিখ দিয়ে কীভাবে খুঁজব?
TOPIC_LOGIN_HISTORY,
            'settings' => <<<'TOPIC_SETTINGS'
What: Settings is the shop company, invoice, SMS, stock, currency, and appearance page.
Why: Invoice header, low stock limit, IMEI, language, panel color, and order SMS come from this page.
Where: Open Setting & Customize → Settings. The page link is SETTINGS_PATH.
How to go: Open Setting & Customize → Settings, or use [সেটিংস খুলুন](SETTINGS_PATH).
What is on the page:
1. General tab: Company Details (Logo, Company name, Email address, Phone, Address), Invoice Settings (Invoice logo type: Logo, Name, or Both; Invoice design: A4 or Pos printer), Other Settings (Low stock quantity, Currency, Has variant, Has IMEI), Appearance (Language: English or Bangla; Panel color).
2. Order SMS tab: Available placeholders, Message template, Preview with sample data, Estimated SMS per order, Encoding.
Placeholders are {customer_name}, {amount}, {paid_amount}, {total_due}, {bill_no}, {order_date}, and {company_name}. Emojis are not allowed. SMS count is not changed on this page. Language and Panel color can also be changed from the top bar. Saving a different language or panel color reloads Settings.
How to save company details:
1. Open Setting & Customize → Settings.
2. On General, fill Company name and the other company fields.
3. Click Save.
How to set order SMS:
1. Open the Order SMS tab.
2. Copy a placeholder if needed, then write the template.
3. Check the preview.
4. Click Save.
How to turn on IMEI: on General tick Has IMEI, then Save. The product Has IMEI checkbox then shows on product create.
A user can ask:
- Settings কী?
- Settings কোথায়?
- Settings কেন লাগে?
- Settings পেজে কী কী আছে?
- প্রতিষ্ঠানের নাম ও লোগো কীভাবে বদলাব?
- ইনভয়েস ডিজাইন কীভাবে বদলাব?
- ভাষা বা প্যানেলের রং কীভাবে বদলাব?
- অর্ডার এসএমএস টেমপ্লেট কীভাবে সেট করব?
- Has IMEI কোথায় চালু করব?
- স্বল্প স্টকের পরিমাণ কোথায় সেট করব?
TOPIC_SETTINGS,
            'accounts' => <<<'TOPIC_ACCOUNTS'
What: Accounts is the shop cash record. Each account is a place for cash, a bank, or a mobile wallet, such as Cash Counter, City Bank, or bKash. A new shop starts with Cash Counter at 0.
Where: Open Accounts in the sidebar. It is a separate menu, not inside a group. The page link is ACCOUNTS_PATH. Create and Edit open as modals on that list.
How to go: Open Accounts in the sidebar, or use [অ্যাকাউন্ট খুলুন](ACCOUNTS_PATH).
Why: Sale, purchase, due payment, expense, customer or supplier wallet, and return refund money must go through an enabled account. Current balance changes when money comes in or goes out.
The Accounts list shows name, Opening balance, Current balance, and an Enabled toggle. Name is searchable.
A user can:
1. Create: Accounts → Create → Account Name and Opening balance (0 or more) → Save. Opening balance above 0 becomes Current balance and writes an Opening Balance history row. Opening balance cannot be negative.
2. Search an account by name.
3. See Opening balance and Current balance on the list.
4. Add money: on the account row click Add Balance → Amount, Owner, optional Note → Add balance. Current balance rises. The owner invested amount rises.
5. Take money out: Withdraw Balance → Amount, Owner, optional Note. If amount is more than Current balance, the panel shows Insufficient balance. The owner withdrawn amount rises.
6. Move money: Transfer → To account (another Enabled account), Amount, optional Note. Source falls, destination rises. Transfer needs at least two enabled accounts. A disabled account cannot be the destination.
7. See movements: History. Columns are Date, Amount, Type, Note. Types are Opening Balance, Received, and Spent / Withdraw.
8. Rename: Edit. Only the name can change. Opening balance is hidden on edit and cannot be changed later.
9. Turn on or off: Enabled toggle. The last enabled account cannot be turned off. The panel says At least one account must stay enabled. A disabled account stays on the list. Add Balance, Withdraw Balance, and History still work. It is left out of new payment pickers.
10. Use an enabled account when taking payment on POS, Add purchase, due payment, expense, customer or supplier wallet, and return refund. If none is chosen or the account is disabled, the panel says Please select a transaction account.
Add Balance and Withdraw Balance need an Owner. If the Owner list is empty, open Owners in the sidebar → Create → Name, optional Mobile and Address → Save.
The Accounts list has no Delete action. Do not tell the user they can delete an account from that list.
TOPIC_ACCOUNTS,
            'owners' => <<<'TOPIC_OWNERS'
What: Owners is the list of shop owners or partners. Each owner can invest money into an account or withdraw money from an account.
Why: Add Balance and Withdraw Balance on Accounts need an Owner. The Owners list shows who invested, who withdrew, and the remaining balance.
Where: Open Owners in the sidebar. It is a separate menu, not inside a group. The page link is OWNERS_PATH. Create and Edit open as modals on that list.
How to go: Open Owners in the sidebar, or use [মালিক খুলুন](OWNERS_PATH).
What is on the page:
1. Create button. Create opens as a modal.
2. Table columns: Name, Mobile, Address, Invested, Withdrawn, Balance. Name, mobile, and address are searchable.
3. Row actions: Edit, Delete.
Balance is invested minus withdrawn.
How to create:
1. Open Owners.
2. Click Create.
3. Enter Name. Mobile and Address are optional.
4. Click Save.
A user can:
1. Search an owner by name, mobile, or address.
2. Create or edit name, mobile, and address.
3. Delete an owner with no invested or withdrawn amount. If the owner has invested or withdrawn funds, the panel says Cannot delete owner.
Invested and withdrawn change from Accounts → Add Balance or Withdraw Balance, not from the Owners form.
A user can ask:
- Owners কী?
- Owners কোথায়?
- Owners কেন লাগে?
- Owners পেজে কী কী আছে?
- মালিক কীভাবে যোগ করব?
- মালিকের ইনভেস্ট বা উইথড্র কোথায় দেখব?
- মালিক কীভাবে এডিট বা ডিলিট করব?
TOPIC_OWNERS,
        ];
    }
}
