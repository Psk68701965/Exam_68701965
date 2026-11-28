<template>
  <main class="container my-5">
    <h1 class="h2 mb-4">รายการสินค้า</h1>

    <div v-if="loading" class="text-center py-5" role="status">กำลังโหลดสินค้า...</div>
    <div v-else-if="error" class="alert alert-danger" role="alert">{{ error }}</div>
    <div v-else-if="products.length === 0" class="alert alert-secondary">ยังไม่มีสินค้า</div>

    <div v-else class="row g-4">
      <article v-for="product in products" :key="product.product_id" class="col-12 col-sm-6 col-lg-4 col-xl-3">
        <div class="card h-100 shadow-sm">
          <img
            v-if="product.image"
            :src="`${uploadsUrl}/${encodeURIComponent(product.image)}`"
            class="card-img-top product-image"
            :alt="product.product_name"
          />
          <div v-else class="product-image-placeholder" aria-hidden="true">ไม่มีรูปภาพ</div>
          <div class="card-body d-flex flex-column">
            <h2 class="h5 card-title">{{ product.product_name }}</h2>
            <p class="card-text text-secondary flex-grow-1">{{ product.description || 'ไม่มีรายละเอียดสินค้า' }}</p>
            <div class="d-flex justify-content-between align-items-center gap-2">
              <strong>{{ formatPrice(product.price) }} บาท</strong>
              <span class="badge" :class="Number(product.stock) > 0 ? 'text-bg-success' : 'text-bg-secondary'">
                {{ Number(product.stock) > 0 ? `คงเหลือ ${product.stock}` : 'สินค้าหมด' }}
              </span>
            </div>
          </div>
        </div>
      </article>
    </div>
  </main>
</template>

<script>
import { ref, onMounted } from "vue";

const apiUrl = "http://localhost/Exam_68701965/php_api/api_product.php";

export default {
  name: "ProductList",
  setup() {
    const products = ref([]);
    const loading = ref(true);
    const error = ref(null);

    const fetchProducts = async () => {
      try {
        const response = await fetch(apiUrl);
        if (!response.ok) throw new Error(`โหลดสินค้าไม่สำเร็จ (${response.status})`);
        const result = await response.json();
        if (!result.success) throw new Error(result.message || "ไม่สามารถดึงข้อมูลสินค้าได้");
        products.value = result.data || [];
      } catch (err) {
        error.value = `${err.message} ตรวจสอบการเชื่อมต่อฐานข้อมูลและ PHP API`;
      } finally {
        loading.value = false;
      }
    };

    const formatPrice = (price) => Number(price).toLocaleString("th-TH", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });

    onMounted(fetchProducts);

    return { products, loading, error, formatPrice, uploadsUrl: "http://localhost/Exam_68701965/php_api/uploads" };
  },
};
</script>

<style scoped>
.product-image,
.product-image-placeholder {
  width: 100%;
  height: 220px;
  object-fit: cover;
}

.product-image-placeholder {
  display: grid;
  place-items: center;
  background: #f1f3f5;
  color: #6c757d;
}
</style>
