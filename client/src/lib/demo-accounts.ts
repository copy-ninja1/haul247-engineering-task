export type DemoAccount = {
  label: string;
  email: string;
  password: string;
  role: string;
  description: string;
};

export const DEMO_ACCOUNTS: DemoAccount[] = [
  {
    label: "Admin",
    email: "admin1000@gmail.com",
    password: "password",
    role: "admin",
    description: "Full access including audit log",
  },
  {
    label: "Operator",
    email: "operator@gmail.com",
    password: "password",
    role: "operator",
    description: "Bookings, trucks, tracking, payments",
  },
  {
    label: "Finance",
    email: "finance@gmail.com",
    password: "password",
    role: "finance",
    description: "Payments and reconciliation",
  },
];
