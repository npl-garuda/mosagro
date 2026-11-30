@php
    use Illuminate\Support\Js;
    $statePath = $getStatePath();
    $products = collect($products ?? [])->values()->all();
@endphp
<div
    wire:ignore
    x-data="{
        search: '',
        state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
        products: {{ Js::from($products) }},
        init() {
            if (! Array.isArray(this.state)) {
                this.state = []
            }
            this.state = this.state.map((id) => Number(id))
        },
        filteredProducts() {
            const q = this.search.trim().toLowerCase()
            if (! q) {
                return this.products
            }
            return this.products.filter((product) =>
                String(product.name).toLowerCase().includes(q)
            )
        },
        docIds(product) {
            return (product.documents || []).map((doc) => Number(doc.id))
        },
        isDocChecked(id) {
            return this.state.map(Number).includes(Number(id))
        },
        isProductChecked(product) {
            const ids = this.docIds(product)
            return ids.length > 0 && ids.every((id) => this.isDocChecked(id))
        },
        isProductIndeterminate(product) {
            const ids = this.docIds(product)
            const selected = ids.filter((id) => this.isDocChecked(id)).length
            return selected > 0 && selected < ids.length
        },
        toggleDoc(id) {
            id = Number(id)
            if (this.isDocChecked(id)) {
                this.state = this.state.map(Number).filter((value) => value !== id)
            } else {
                this.state = [...this.state.map(Number), id]
            }
        },
        toggleProduct(product) {
            const ids = this.docIds(product)
            if (this.isProductChecked(product)) {
                this.state = this.state.map(Number).filter((value) => ! ids.includes(value))
            } else {
                this.state = [...new Set([...this.state.map(Number), ...ids])]
            }
        },
    }"
    style="display:flex;flex-direction:column;gap:12px;"
>
    <div class="fi-input-wrp">
        <div class="fi-input-wrp-content-ctn">
            <input
                type="search"
                x-model="search"
                placeholder="Поиск препарата..."
                class="fi-input"
            />
        </div>
    </div>
    <template x-if="filteredProducts().length === 0">
        <p style="margin:0;font-size:14px;opacity:0.7;">
            Нет препаратов с документами для привязки.
        </p>
    </template>
    <div style="max-height:24rem;overflow-y:auto;border:1px solid rgba(128,128,128,0.35);border-radius:8px;">
        <template x-for="product in filteredProducts()" :key="product.id">
            <div style="padding:12px 14px;border-bottom:1px solid rgba(128,128,128,0.25);">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;margin:0;">
                    <input
                        type="checkbox"
                        class="fi-checkbox-input"
                        :checked="isProductChecked(product)"
                        :indeterminate="isProductIndeterminate(product)"
                        x-on:change="toggleProduct(product)"
                    />
                    <span style="font-weight:700;font-size:14px;line-height:1.3;" x-text="product.name"></span>
                </label>
                <div style="margin:8px 0 0 28px;padding-left:14px;border-left:2px solid rgba(128,128,128,0.35);display:flex;flex-direction:column;gap:6px;">
                    <template x-for="doc in product.documents" :key="doc.id">
                        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;margin:0;">
                            <input
                                type="checkbox"
                                class="fi-checkbox-input"
                                :checked="isDocChecked(doc.id)"
                                x-on:change="toggleDoc(doc.id)"
                            />
                            <span style="font-weight:400;font-size:13px;line-height:1.3;opacity:0.9;" x-text="doc.title"></span>
                        </label>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
