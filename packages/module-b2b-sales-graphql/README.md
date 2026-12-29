# MageOS_B2BSalesGraphQl

Customer-facing storefront GraphQL adapter for the **buying context** of a cart
— the company, unit and membership a customer is buying as. It is a thin layer
over `MageOS\B2BSales\Api\BuyingContextManagementInterface`
(module-b2b-sales); all the membership, unit and pricing rules live in that
service, not here.

## Schema

`type Cart` gains a `buying_context` field, and a `selectBuyingContext` mutation
opens the cart for a buying option, returning that option's own cart.

```graphql
mutation {
  selectBuyingContext(input: { company_id: 7, company_unit_id: 3 }) {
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
  cart(cart_id: "<the id the mutation returned>") {
    buying_context { is_personal company_name company_unit_name }
  }
}
```

- **Each buying option keeps its own cart; items never move between them.** The
  mutation returns the selected option's active cart, *creating it* if the
  customer had none, and hands back its `id` — use that id for all later cart
  operations on that option. There is no `cart_id` in: the client sends the
  option, the service picks the cart.
- **`company_id` omitted or null** selects the personal (B2C) cart.
- **`company_unit_id` omitted** uses the company's default unit.
- **Changing the unit within the current company** reuses the same company cart,
  re-stamps it to the new unit and recollects totals (prices may change); only
  selecting a *different* company (or personal) opens a different cart.
- The customer must be an active member of an approved company, on that
  company's website, for an open unit they may buy for. Company pricing arrives
  later with PriceList; until then prices follow the member's own customer group.

## Scope

Read + select only. The list of options a customer *may* select is derived from
their memberships (company GraphQL) and is not duplicated here.
