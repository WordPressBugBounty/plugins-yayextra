/**
 * YayExtra + Bookings for WooCommerce (Plugin Republic): add the booking cost to "Total price".
 *
 * A booking product has no price of its own and no quantity field, so YayExtra's total
 * (product price + options) x quantity comes out as 0. Bookings writes the cost of the
 * selected date/slot into #calculated_booking_cost, in the currency being shopped in.
 */
(function ($) {
  if (!window.wp || !wp.hooks || "undefined" === typeof YAYE_CLIENT_DATA) {
    return;
  }

  const totalPriceSelector = ".yayextra-total-price .total-price";

  // Price markup as first rendered by PHP (symbol, position), reused for every total.
  const priceTemplate = $(totalPriceSelector).html();

  function getCurrentYayCurrency() {
    if (
      "undefined" === typeof YayCurrency_Callback ||
      "undefined" === typeof yayCurrency
    ) {
      return null;
    }
    const currencyID = YayCurrency_Callback.Helper.getCookie(
      yayCurrency.cookie_name
    );
    return YayCurrency_Callback.Helper.getCurrentCurrency(currencyID) || null;
  }

  // Option prices are kept in the store currency.
  function convertFromStoreCurrency(price) {
    if (getCurrentYayCurrency()) {
      return parseFloat(YayCurrency_Callback.Helper.handelConvertPrice(price));
    }
    return price;
  }

  function formatNumber(amount) {
    let decimals = YAYE_CLIENT_DATA.wc_currency.decimals;
    let decimalSeparator = YAYE_CLIENT_DATA.wc_currency.decimal_separator;
    let thousandSeparator = YAYE_CLIENT_DATA.wc_currency.thousand_separator;

    const currency = getCurrentYayCurrency();
    if (currency) {
      decimals = currency.numberDecimal;
      decimalSeparator = currency.decimalSeparator;
      thousandSeparator = currency.thousandSeparator;
    }

    const parts = Math.abs(amount)
      .toFixed(parseInt(decimals) || 0)
      .split(".");
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousandSeparator);
    return (amount < 0 ? "-" : "") + parts.join(decimalSeparator);
  }

  // Put the amount into the number of the template price, keeping its markup.
  function renderPrice(amount) {
    const wrap = $("<div>").html(priceTemplate);
    const textNode = wrap
      .find("*")
      .addBack()
      .contents()
      .filter(function () {
        return 3 === this.nodeType && /\d/.test(this.nodeValue);
      })
      .get(0);

    if (!textNode) {
      return null;
    }
    textNode.nodeValue = textNode.nodeValue.replace(
      /\d(?:[\d.,'\s ]*\d)?/,
      formatNumber(amount)
    );
    return wrap.html();
  }

  function getBookingCost() {
    return parseFloat($("#calculated_booking_cost").val()) || 0;
  }

  function getTotalPriceOriginalData() {
    return {
      total_options_original: $(".yaye-total-options-original").attr(
        "data-total-options-price-original"
      ),
      total_fee_original: $(".yaye-total-fee-original").attr(
        "data-total-fee-original"
      ),
      product_price_original: $(".yaye-product-price-original").attr(
        "data-product-price-original"
      ),
    };
  }

  wp.hooks.addFilter(
    "yaye_total_price_hook",
    "yayextra/bookings-for-woocommerce",
    function (priceHtml, quantity, totalPriceOriginalData) {
      if ($("#calculated_booking_cost").length < 1 || !priceTemplate) {
        return priceHtml;
      }

      const data = totalPriceOriginalData || {};
      let total =
        getBookingCost() +
        convertFromStoreCurrency(parseFloat(data.total_options_original) || 0);

      if (YAYE_CLIENT_DATA.hooks.include_fee_discount_in_total_price) {
        total += convertFromStoreCurrency(
          parseFloat(data.total_fee_original) || 0
        );
      }

      // No quantity field on a booking product: one booking per cart line.
      total *= parseInt(quantity) || 1;

      return renderPrice(total) || priceHtml;
    },
    5
  );

  // YayExtra only recalculates on option changes; Bookings fires this when the cost changes.
  $("body").on("pewc_force_update_total_js", function () {
    const totalPriceEl = $(totalPriceSelector);
    if (totalPriceEl.length < 1) {
      return;
    }
    let quantity = 0;
    if ($(".quantity input.qty").length > 0) {
      quantity = $(".quantity input.qty").val();
    } else if ($(".quantity select.qty").length > 0) {
      quantity = $(".quantity select.qty").val();
    }
    totalPriceEl.html(
      wp.hooks.applyFilters(
        "yaye_total_price_hook",
        totalPriceEl.html(),
        quantity,
        getTotalPriceOriginalData()
      )
    );
  });
})(jQuery);
