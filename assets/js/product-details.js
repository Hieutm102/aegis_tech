
document.addEventListener("DOMContentLoaded", () => {
    const quantityInput = document.getElementById("quantity");
    const decreaseButton = document.getElementById("decreaseQuantity");
    const increaseButton = document.getElementById("increaseQuantity");
    const addCartButton = document.getElementById("detailAddCart");
    const message = document.getElementById("detailMessage");

    function getQuantity() {
        let quantity = Number(quantityInput.value);

        if (!Number.isInteger(quantity) || quantity < 1) {
            quantity = 1;
        }

        if (quantity > 99) {
            quantity = 99;
        }

        quantityInput.value = quantity;
        return quantity;
    }

    decreaseButton.addEventListener("click", () => {
        quantityInput.value = Math.max(1, getQuantity() - 1);
    });

    increaseButton.addEventListener("click", () => {
        quantityInput.value = Math.min(99, getQuantity() + 1);
    });

    quantityInput.addEventListener("change", getQuantity);

    addCartButton.addEventListener("click", () => {
        const quantity = getQuantity();

        message.textContent =
            `${quantity} item(s) added to your demo cart.`;
    });
});
