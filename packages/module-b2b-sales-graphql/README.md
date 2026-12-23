# MageOS_B2BSalesGraphQl

Customer-facing storefront GraphQL adapter for the **buying context** of a cart
— the company, unit and membership a customer is buying as. It is a thin layer
over `MageOS\B2BSales\Api\BuyingContextManagementInterface`
(module-b2b-sales); all the membership, unit and pricing rules live in that
service, not here.

## Schema

`type Cart` gains a `buying_context` field, and a `setBuyingContext` mutation
switches the context of an existing cart.

```graphql
mutation {
  setBuyingContext(input: { cart_id: "abc123", company_id: 7, company_unit_id: 3 }) {
    cart { id prices { grand_total { value } } }
    buying_context {
      is_personal
      company_id company_name
      company_unit_id company_unit_name
      company_member_id
    }
  }
}

query {
  cart(cart_id: "abc123") {
    buying_context { is_personal company_name company_unit_name }
  }
}
```

- **`company_id` omitted or null** switches the cart back to a personal (B2C)
  context.
- **`company_unit_id` omitted** uses the company's default unit.
- The customer must be an active member of the company; the mutation resolves
  the cart through `GetCartForUser`, so it only ever touches a cart the caller
  owns.
- Switching reprices the cart to the company's customer group, so the returned
  `cart` carries up-to-date prices and totals.

## Scope

Read + switch only. The list of contexts a customer *may* switch to is derived
from their memberships (company GraphQL) and is not duplicated here.
