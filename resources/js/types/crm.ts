import type {
    Country,
    District,
    Location,
    LocationWithDistrict,
    NamedOption,
    RateBasis,
    RateTier,
    Route,
    State,
} from '@/types/admin';

/** A person to reach at a contact, customer or supplier beside its own number. */
export type ContactPerson = {
    id: number;
    name: string;
    role: string | null;
    phone: string | null;
    email: string | null;
};

export type Contact = {
    id: number;
    branch_id: number;
    contact_type_id: number;
    name: string;
    phone: string | null;
    email: string | null;
    gst_number: string | null;
    rate_tier: RateTier | null;
    address: string | null;
    country_id: number | null;
    state_id: number | null;
    district_id: number | null;
    location_id: number | null;
    route_id: number | null;
    assigned_to: number | null;
    created_by: number | null;
    created_at: string;
    additional_contacts?: ContactPerson[];
};

export type ContactListItem = Contact & {
    contact_type: NamedOption;
    location: NamedOption | null;
    district: NamedOption | null;
    assignee: NamedOption | null;
    creator: NamedOption | null;
};

/** A contact shaped for a select box, carrying its type for the label. */
export type ContactSelectOption = NamedOption & {
    contact_type: NamedOption | null;
};

/** Build a "Name (Type)" label for a contact select option. */
export function contactOptionLabel(contact: ContactSelectOption): string {
    return contact.contact_type
        ? `${contact.name} (${contact.contact_type.name})`
        : contact.name;
}

export type ContactDetail = Contact & {
    contact_type: NamedOption;
    country: Country | null;
    state: State | null;
    district: District | null;
    location: Location | null;
    route: Route | null;
    assignee: NamedOption | null;
    creator: NamedOption | null;
    branch: NamedOption;
    additional_contacts: ContactPerson[];
};

export type Customer = {
    id: number;
    branch_id: number;
    name: string;
    phone: string | null;
    email: string | null;
    gst_number: string | null;
    address: string | null;
    country_id: number | null;
    state_id: number | null;
    district_id: number | null;
    location_id: number | null;
    route_id: number | null;
    assigned_to: number | null;
    created_by: number | null;
    /** The rate tier this customer's quotations are priced at by default. */
    rate_tier: RateTier | null;
    additional_contacts?: ContactPerson[];
};

export type CustomerListItem = Customer & {
    assignee: NamedOption | null;
    creator: NamedOption | null;
};

export type CustomerDetail = Customer & {
    country: Country | null;
    state: State | null;
    district: District | null;
    location: Location | null;
    route: Route | null;
    assignee: NamedOption | null;
    creator: NamedOption | null;
    branch: NamedOption;
    additional_contacts: ContactPerson[];
};

export type EnquiryStatus = 'new' | 'in_progress' | 'converted' | 'lost';

export type Enquiry = {
    id: number;
    branch_id: number;
    customer_id: number | null;
    contact_id: number | null;
    project_id: number | null;
    product_id: number | null;
    assigned_to: number | null;
    status: EnquiryStatus;
    source: string | null;
    remarks: string | null;
};

export type EnquiryListItem = Enquiry & {
    customer: NamedOption | null;
    contact: NamedOption | null;
    project: NamedOption | null;
    product: NamedOption | null;
    assignee: NamedOption | null;
};

export type EnquiryDetail = Enquiry & {
    customer: NamedOption | null;
    contact: NamedOption | null;
    project: NamedOption | null;
    product: NamedOption | null;
    assignee: NamedOption | null;
    branch: NamedOption;
};

export type EnquiryStatusCount = { status: EnquiryStatus; count: number };

export type TaskStatus = 'todo' | 'in_progress' | 'done';

/** What a task can be about; mirrors TaskLinks::KINDS. */
export type TaskLinkKind =
    | 'customer'
    | 'contact'
    | 'builder'
    | 'project'
    | 'enquiry'
    | 'quotation';

export type TaskLink = {
    kind: TaskLinkKind;
    id: number;
    name: string;
    /** Only there when the user may open the record. */
    url: string | null;
};

export type Task = {
    id: number;
    title: string;
    description: string | null;
    assigned_to: number | null;
    due_date: string | null;
    status: TaskStatus;
    links: TaskLink[];
    assignee: NamedOption | null;
    creator: NamedOption | null;
};

export type ActivityAuthor = {
    id: number;
    name: string;
};

export type Note = {
    id: number;
    body: string;
    user: ActivityAuthor;
    created_at: string;
};

export type Reminder = {
    id: number;
    title: string;
    remind_at: string;
    status: 'pending' | 'done';
    user: ActivityAuthor;
    created_at: string;
};

export type VisitType =
    | 'Site Visit'
    | 'Client Meeting'
    | 'Follow-up'
    | 'Inspection'
    | 'Other';

export type VisitReport = {
    id: number;
    branch_id: number;
    visit_date: string;
    visit_type: VisitType;
    objective: string;
    report: string | null;
    next_meeting_date: string | null;
    next_call_date: string | null;
    location_id: number | null;
    route_id: number | null;
    created_at: string;
};

/** A meeting or call planned in a visit report, for the dashboard. */
export type FollowUp = {
    id: number;
    due_on: string;
    actions: ('meet' | 'call')[];
    parties: {
        type: 'contact' | 'customer' | 'builder' | 'project';
        id: number;
        name: string;
        phone: string | null;
    }[];
    objective: string;
    report: string | null;
    visit_type: VisitType;
    visit_date: string;
    location: string | null;
};

export type FollowUpList = { items: FollowUp[]; total: number };

export type VisitReportListItem = VisitReport & {
    user: ActivityAuthor;
    projects: NamedOption[];
    customers: NamedOption[];
    contacts: NamedOption[];
    builders: NamedOption[];
};

export type VisitReportDetail = VisitReport & {
    user: ActivityAuthor;
    branch: NamedOption;
    location: LocationWithDistrict | null;
    route: Route | null;
    projects: NamedOption[];
    customers: NamedOption[];
    contacts: NamedOption[];
    builders: NamedOption[];
};

/** A past visit report sharing a linked entity with the current one. */
export type VisitReportHistoryItem = {
    id: number;
    visit_date: string;
    visit_type: VisitType;
    objective: string;
    user: ActivityAuthor | null;
    contacts: NamedOption[];
    customers: NamedOption[];
    projects: NamedOption[];
    builders: NamedOption[];
};

/** A single audit-log timeline entry. */
export type AuditLogEntry = {
    id: number;
    action: string;
    description: string;
    user: ActivityAuthor | null;
    created_at: string;
};

export type VisitReportTypeCount = { type: VisitType; count: number };

export type VisitReportMonthCount = { month: string; count: number };

export type QuotationStatus =
    | 'draft'
    | 'sent'
    | 'accepted'
    | 'rejected'
    | 'expired';

export type QuotationItem = {
    id: number;
    quotation_id: number;
    product_id: number | null;
    description: string;
    hsn_code: string | null;
    quantity: string;
    unit: string | null;
    rate_tier: QuotationLineRateTier | null;
    /** What `price_percent` is stated against: off MRP, or on cost. */
    price_basis: RateBasis | null;
    /** The MRP, or the cost plus any freight. */
    list_price: string | null;
    price_percent: string | null;
    /** The line's own price, before any agent commission. */
    base_price: string | null;
    /** The printed price, agent commission included. */
    unit_price: string;
    tax_percentage: string;
    tax_amount: string;
    product?: NamedOption | null;
};

export type QuotationSupplyType = 'intra' | 'inter';

export type OrderType = 'sale' | 'purchase';

export type OrderStatus =
    | 'draft'
    | 'confirmed'
    | 'partially_fulfilled'
    | 'fulfilled'
    | 'cancelled';

export type OrderItem = {
    unit?: string | null;
    price_basis?: 'mrp' | 'cost' | null;
    adjustment_percent?: string;
    id: number;
    order_id: number;
    product_id: number | null;
    description: string;
    hsn_code: string | null;
    quantity: string;
    unit_price: string;
    tax_percentage: string;
    tax_amount: string;
    product: NamedOption | null;
};

export type Order = {
    id: number;
    branch_id: number;
    type: OrderType;
    number: string;
    customer_id: number | null;
    supplier_id: number | null;
    gstin: string | null;
    supply_type: QuotationSupplyType;
    order_date: string;
    expected_date: string | null;
    status: OrderStatus;
    subtotal: string;
    discount: string;
    tax_amount: string;
    cgst_amount: string;
    sgst_amount: string;
    igst_amount: string;
    total: string;
    notes: string | null;
    terms: string | null;
    details?: string | null;
    site_address?: string | null;
    freight?: string;
    freight_tax_percent?: string;
    created_by: number | null;
    created_at: string;
};

export type OrderListItem = Order & {
    customer: NamedOption | null;
    supplier: NamedOption | null;
    creator: NamedOption | null;
};

export type Supplier = {
    id: number;
    name: string;
    contact_person: string | null;
    phone: string | null;
    email: string | null;
    gst_number: string | null;
    address: string | null;
    is_active: boolean;
    purchase_orders_count?: number;
    additional_contacts?: ContactPerson[];
    company?: NamedOption;
};

/** A customer or supplier in the order form's party picker. */
export type OrderPartyOption = NamedOption & { gst_number: string | null };

/** An order as listed on a customer's page. */
export type OrderSummary = Pick<
    Order,
    'id' | 'number' | 'status' | 'total' | 'order_date'
>;

export type OrderDetail = Order & {
    customer: (NamedOption & { gst_number: string | null }) | null;
    supplier: Supplier | null;
    creator: NamedOption | null;
    branch: NamedOption;
    items: OrderItem[];
};

/** What a product picker shows under a product's name, and its picture. */
export type ProductPickerDetails = {
    code: string | null;
    image_url: string | null;
    brand: NamedOption | null;
};

/** A product as the enquiry and project pickers receive it. */
export type ProductPickerOption = NamedOption & ProductPickerDetails;

export type OrderProductOption = ProductPickerOption & {
    branch_prices?: {
        branch_id: number;
        mrp: string | null;
        cost: string | null;
    }[];
    unit: string | null;
    hsn_code: string | null;
    price: string | null;
    taxable_amount: string | null;
    tax_percentage: string;
};

/** A product in the quotation line picker, with its ex-tax rates per branch. */
export type QuotationProductOption = ProductPickerOption & {
    unit?: string | null;
    price: string | null;
    taxable_amount: string | null;
    hsn_code: string | null;
    tax_percentage: string;
    rates: Record<number, QuotationBranchRates>;
};

/**
 * A product's pricing in one branch: the ex-tax rate per tier, and the MRP or
 * cost (with the tier percentages that imply any freight) they come from.
 */
export type QuotationBranchRates = Record<RateTier, string | null> & {
    mrp: string | null;
    cost: string | null;
    rate_basis: RateBasis | null;
    sr_discount: string | null;
    pr_discount: string | null;
    cr_discount: string | null;
};

/** A line's price type: a branch rate tier, or a custom discount off MRP. */
export type QuotationLineRateTier = RateTier | 'custom';

export type Quotation = {
    id: number;
    branch_id: number;
    number: string;
    version: number;
    parent_id: number | null;
    customer_id: number | null;
    contact_id: number | null;
    project_id: number | null;
    enquiry_id: number | null;
    builder_id: number | null;
    gstin: string | null;
    supply_type: QuotationSupplyType;
    rate_tier: RateTier | null;
    quotation_date: string;
    valid_until: string | null;
    status: QuotationStatus;
    subtotal: string;
    discount: string;
    agent_commission: string;
    tax_percent: string;
    tax_amount: string;
    cgst_amount: string;
    sgst_amount: string;
    igst_amount: string;
    total: string;
    notes: string | null;
    terms: string | null;
    details?: string | null;
    site_address?: string | null;
    freight?: string;
    freight_tax_percent?: string;
    created_by: number | null;
    created_at: string;
};

export type QuotationListItem = Quotation & {
    customer: NamedOption | null;
    contact: NamedOption | null;
    builder: NamedOption | null;
    project: NamedOption | null;
    creator: NamedOption | null;
};

export type QuotationDetail = Quotation & {
    customer:
        | (NamedOption & {
              phone: string | null;
              email: string | null;
              address: string | null;
              gst_number: string | null;
              state: (NamedOption & { code: string | null }) | null;
          })
        | null;
    contact:
        | (NamedOption & {
              phone: string | null;
              email: string | null;
              address: string | null;
              gst_number: string | null;
              state: (NamedOption & { code: string | null }) | null;
          })
        | null;
    project:
        | (NamedOption & {
              address: string | null;
              owner_phone: string | null;
              owner_email: string | null;
              state: (NamedOption & { code: string | null }) | null;
          })
        | null;
    enquiry: { id: number; contact: NamedOption | null } | null;
    builder:
        | (NamedOption & {
              phone: string | null;
              email: string | null;
              address: string | null;
              gst_number: string | null;
              state: (NamedOption & { code: string | null }) | null;
          })
        | null;
    creator: NamedOption | null;
    branch: NamedOption;
    items: QuotationItem[];
};

/** One printed line of a quotation. */
export type InvoiceLine = {
    sl: number;
    description: string;
    /** The picked product's brand, code and image; null for typed-in lines. */
    brand: string | null;
    code: string | null;
    image_url: string | null;
    hsn: string | null;
    quantity: number;
    unit: string;
    rate: number;
    amount: number;
    detail: string | null;
    discount_percent: number;
    net_rate: number;
    net_amount: number;
};

/** One row of the HSN tax summary printed under the totals. */
export type InvoiceTaxSummaryRow = {
    hsn: string;
    taxable: number;
    rate: number;
    cgst: number;
    sgst: number;
    igst: number;
    tax: number;
};

/** A quotation worked out the way its printed invoice states it. */
export type QuotationInvoice = {
    lines: InvoiceLine[];
    subtotal: number;
    discount: number;
    discount_percent: number;
    taxable_value: number;
    freight: number;
    freight_tax_percent: number;
    taxable_total: number;
    tax_lines: { label: string; rate: number; amount: number }[];
    tax_total: number;
    round_off: number;
    total: number;
    total_quantity: number;
    total_unit: string | null;
    hsn_summary: InvoiceTaxSummaryRow[];
    inter_state: boolean;
    amount_in_words: string;
    tax_in_words: string;
};

/** The seller identity a quotation is raised under. */
export type CompanyProfile = {
    name?: string | null;
    address?: string[];
    phone?: string | null;
    mobile?: string | null;
    udyam?: string | null;
    gstin?: string | null;
    state?: { name?: string | null; code?: string | null };
    email?: string | null;
    bank?: {
        name?: string | null;
        account?: string | null;
        branch?: string | null;
        ifsc?: string | null;
        branch_ifsc?: string | null;
    };
    website?: string | null;
    declaration?: string | null;
    quotation_title?: string | null;
    footer?: string | null;
};

/**
 * A compact quotation row for listing on related profile pages
 * (contact, project, enquiry, builder).
 */
export type QuotationSummary = Pick<
    Quotation,
    | 'id'
    | 'number'
    | 'version'
    | 'status'
    | 'total'
    | 'quotation_date'
    | 'created_at'
>;

/** A single entry in a quotation's revision history. */
export type QuotationVersion = Pick<
    Quotation,
    'id' | 'number' | 'version' | 'status' | 'total' | 'created_at'
>;

/** What the create forms of the CRM records let the user choose from. */
export type RecordFormOptions = {
    countries: Country[];
    routes: Route[];
    users: NamedOption[];
    branches: NamedOption[];
    contactTypes: NamedOption[];
    projectCategories: NamedOption[];
    builders: NamedOption[];
    contacts: (NamedOption & { contact_type: NamedOption })[];
    statuses: string[];
};
