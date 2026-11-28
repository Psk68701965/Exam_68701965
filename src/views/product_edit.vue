<template>
  <main class="container my-4">
    <div class="d-flex justify-content-between align-items-center gap-3 mb-4">
      <h1 class="h2 mb-0">จัดการข้อมูลพนักงาน</h1>
      <button class="btn btn-primary text-nowrap" @click="openAddModal">
        <i class="bi bi-person-plus me-1"></i> เพิ่มพนักงาน
      </button>
    </div>

    <div v-if="loading" class="text-center py-5" role="status">กำลังโหลดข้อมูลพนักงาน...</div>
    <div v-else-if="error" class="alert alert-danger" role="alert">{{ error }}</div>

    <div v-else class="table-responsive">
      <table class="table table-striped table-hover align-middle">
        <thead class="table-light">
          <tr>
            <th>รหัส</th>
            <th>รูปภาพ</th>
            <th>ชื่อ-นามสกุล</th>
            <th>ที่อยู่</th>
            <th>โทรศัพท์</th>
            <th>ชื่อผู้ใช้</th>
            <th class="text-end">จัดการ</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="employee in paginatedEmployees" :key="employee.emp_id">
            <td>{{ employee.emp_id }}</td>
            <td>
              <img v-if="employee.image" :src="`${uploadsUrl}/${encodeURIComponent(employee.image)}`" class="employee-image" :alt="`${employee.first_name} ${employee.last_name}`" />
              <span v-else class="text-secondary">-</span>
            </td>
            <td>{{ employee.first_name }} {{ employee.last_name }}</td>
            <td class="address-cell">{{ employee.address || '-' }}</td>
            <td>{{ employee.phone || '-' }}</td>
            <td>{{ employee.username }}</td>
            <td class="text-end text-nowrap">
              <button class="btn btn-outline-primary btn-sm me-2" title="แก้ไข" @click="openEditModal(employee)">
                <i class="bi bi-pencil-square"></i>
              </button>
              <button class="btn btn-outline-danger btn-sm" title="ลบ" @click="deleteEmployee(employee.emp_id)">
                <i class="bi bi-trash3"></i>
              </button>
            </td>
          </tr>
          <tr v-if="employees.length === 0">
            <td colspan="7" class="text-center text-secondary py-4">ยังไม่มีข้อมูลพนักงาน</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="totalPages > 1" class="d-flex justify-content-between align-items-center">
      <label class="d-flex align-items-center gap-2">
        แสดง
        <select v-model.number="itemsPerPage" class="form-select form-select-sm page-size">
          <option :value="5">5</option>
          <option :value="10">10</option>
          <option :value="20">20</option>
        </select>
        รายการ
      </label>
      <div class="btn-group" role="group" aria-label="เปลี่ยนหน้า">
        <button class="btn btn-outline-secondary btn-sm" :disabled="currentPage === 1" @click="currentPage--">ก่อนหน้า</button>
        <button class="btn btn-outline-secondary btn-sm" disabled>{{ currentPage }} / {{ totalPages }}</button>
        <button class="btn btn-outline-secondary btn-sm" :disabled="currentPage === totalPages" @click="currentPage++">ถัดไป</button>
      </div>
    </div>

    <div class="modal fade" id="employeeModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title h5">{{ isEditMode ? 'แก้ไขข้อมูลพนักงาน' : 'เพิ่มพนักงาน' }}</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
          </div>
          <form @submit.prevent="saveEmployee">
            <div class="modal-body">
              <div v-if="formError" class="alert alert-danger">{{ formError }}</div>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">ชื่อ</label>
                  <input v-model.trim="form.first_name" class="form-control" maxlength="100" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">นามสกุล</label>
                  <input v-model.trim="form.last_name" class="form-control" maxlength="100" required />
                </div>
                <div class="col-12">
                  <label class="form-label">ที่อยู่</label>
                  <textarea v-model.trim="form.address" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-md-6">
                  <label class="form-label">โทรศัพท์</label>
                  <input v-model.trim="form.phone" class="form-control" maxlength="20" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">รูปภาพ</label>
                  <input ref="imageInput" type="file" class="form-control" accept="image/*" :required="!isEditMode" @change="handleImage" />
                  <img v-if="isEditMode && form.image" :src="`${uploadsUrl}/${encodeURIComponent(form.image)}`" class="current-image mt-2" alt="รูปพนักงานปัจจุบัน" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">ชื่อผู้ใช้</label>
                  <input v-model.trim="form.username" class="form-control" maxlength="30" autocomplete="username" required />
                </div>
                <div class="col-md-6">
                  <label class="form-label">{{ isEditMode ? 'รหัสผ่านใหม่ (เว้นว่างหากไม่เปลี่ยน)' : 'รหัสผ่าน' }}</label>
                  <input v-model="form.password" type="password" class="form-control" maxlength="128" :required="!isEditMode" :autocomplete="isEditMode ? 'new-password' : 'new-password'" />
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">
                {{ saving ? 'กำลังบันทึก...' : 'บันทึกข้อมูล' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>
</template>

<script>
import { computed, onMounted, ref, watch } from "vue";

const apiUrl = "http://localhost/Exam_68701965/php_api/employee_api.php";

const emptyForm = () => ({
  emp_id: null,
  first_name: "",
  last_name: "",
  address: "",
  phone: "",
  image: "",
  username: "",
  password: "",
});

export default {
  name: "EmployeeManagement",
  setup() {
    const employees = ref([]);
    const loading = ref(true);
    const error = ref("");
    const formError = ref("");
    const saving = ref(false);
    const isEditMode = ref(false);
    const form = ref(emptyForm());
    const imageFile = ref(null);
    const imageInput = ref(null);
    const currentPage = ref(1);
    const itemsPerPage = ref(10);
    let modalInstance;

    const totalPages = computed(() => Math.ceil(employees.value.length / itemsPerPage.value));
    const paginatedEmployees = computed(() => {
      const start = (currentPage.value - 1) * itemsPerPage.value;
      return employees.value.slice(start, start + itemsPerPage.value);
    });

    const fetchEmployees = async () => {
      loading.value = true;
      error.value = "";
      try {
        const response = await fetch(apiUrl);
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || "ไม่สามารถโหลดข้อมูลพนักงานได้");
        employees.value = result.data || [];
      } catch (err) {
        error.value = `${err.message} ตรวจสอบการเชื่อมต่อฐานข้อมูลและ PHP API`;
      } finally {
        loading.value = false;
      }
    };

    const resetForm = () => {
      form.value = emptyForm();
      imageFile.value = null;
      formError.value = "";
      if (imageInput.value) imageInput.value.value = "";
    };

    const showModal = () => {
      const modalElement = document.getElementById("employeeModal");
      modalInstance = window.bootstrap.Modal.getOrCreateInstance(modalElement);
      modalInstance.show();
    };

    const openAddModal = () => {
      resetForm();
      isEditMode.value = false;
      showModal();
    };

    const openEditModal = (employee) => {
      resetForm();
      isEditMode.value = true;
      form.value = { ...emptyForm(), ...employee, password: "" };
      showModal();
    };

    const handleImage = (event) => {
      imageFile.value = event.target.files?.[0] || null;
    };

    const saveEmployee = async () => {
      saving.value = true;
      formError.value = "";
      const formData = new FormData();
      formData.append("action", isEditMode.value ? "update" : "add");
      for (const [key, value] of Object.entries(form.value)) {
        if (value !== null && key !== "image") formData.append(key, value);
      }
      if (imageFile.value) formData.append("image", imageFile.value);

      try {
        const response = await fetch(apiUrl, { method: "POST", body: formData });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || "บันทึกข้อมูลไม่สำเร็จ");
        modalInstance.hide();
        await fetchEmployees();
        resetForm();
      } catch (err) {
        formError.value = err.message;
      } finally {
        saving.value = false;
      }
    };

    const deleteEmployee = async (id) => {
      if (!confirm("ยืนยันการลบข้อมูลพนักงานนี้หรือไม่?")) return;
      const formData = new FormData();
      formData.append("action", "delete");
      formData.append("emp_id", id);
      try {
        const response = await fetch(apiUrl, { method: "POST", body: formData });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || "ลบข้อมูลไม่สำเร็จ");
        await fetchEmployees();
      } catch (err) {
        error.value = err.message;
      }
    };

    watch(itemsPerPage, () => { currentPage.value = 1; });
    watch(totalPages, (pages) => {
      if (pages > 0 && currentPage.value > pages) currentPage.value = pages;
    });
    onMounted(fetchEmployees);

    return {
      employees,
      loading,
      error,
      formError,
      saving,
      isEditMode,
      form,
      imageInput,
      uploadsUrl: "http://localhost/Exam_68701965/php_api/uploads",
      currentPage,
      itemsPerPage,
      totalPages,
      paginatedEmployees,
      openAddModal,
      openEditModal,
      handleImage,
      saveEmployee,
      deleteEmployee,
    };
  },
};
</script>

<style scoped>
.employee-image,
.current-image {
  width: 52px;
  height: 52px;
  border-radius: 4px;
  object-fit: cover;
}

.current-image {
  width: 90px;
  height: 90px;
}

.address-cell {
  min-width: 180px;
  max-width: 300px;
}

.page-size {
  width: 76px;
}
</style>