<template>
  <div>
    <div class="bg-white rounded-xl p-6">
      <!-- Header -->
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-xl font-semibold text-gray-900">公告管理</h2>
        <button
          @click="handleAdd"
          class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
        >
          <PlusIcon class="w-5 h-5 mr-1" />
          新增公告
        </button>
      </div>

      <!-- 表格 -->
      <UiTable :columns="columns" :data="notices" :loading="loading">
        <template #priority="{ row }">
          <UiBadge
            :type="row.priority === 'high' ? 'danger' : 'default'"
            :text="row.priority === 'high' ? '高' : '普通'"
          />
        </template>
        <template #status="{ row }">
          <UiBadge
            :type="row.status === 1 ? 'success' : 'default'"
            :text="row.status === 1 ? '已发布' : '草稿'"
          />
        </template>
        <template #actions="{ row }">
          <div class="flex items-center gap-2">
            <button
              @click="handleEdit(row)"
              class="px-3 py-1 text-xs font-medium border border-blue-500 text-blue-600 hover:bg-blue-50 rounded transition-colors"
            >
              编辑
            </button>
            <button
              @click="handleDelete(row)"
              class="px-3 py-1 text-xs font-medium border border-red-500 text-red-600 hover:bg-red-50 rounded transition-colors"
            >
              删除
            </button>
          </div>
        </template>
      </UiTable>

      <!-- 分页 -->
      <UiPagination
        v-model:current-page="pagination.page"
        v-model:page-size="pagination.page_size"
        :total="pagination.total"
        @update:current-page="loadNotices"
        @update:page-size="loadNotices"
      />
    </div>

    <!-- 新增/编辑弹窗 -->
    <UiModal
      v-model="showDialog"
      :title="editMode ? '编辑公告' : '新增公告'"
      width="sm:max-w-xl"
    >
      <form @submit.prevent="handleSubmit">
        <UiInput
          v-model="form.title"
          label="标题"
          placeholder="请输入公告标题"
          :error="errors.title"
        />

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-2"
            >优先级</label
          >
          <div class="flex gap-4">
            <label class="inline-flex items-center">
              <input
                type="radio"
                v-model="form.priority"
                value="normal"
                class="text-blue-600"
              />
              <span class="ml-2">普通</span>
            </label>
            <label class="inline-flex items-center">
              <input
                type="radio"
                v-model="form.priority"
                value="high"
                class="text-blue-600"
              />
              <span class="ml-2">高</span>
            </label>
          </div>
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-2"
            >状态</label
          >
          <div class="flex gap-4">
            <label class="inline-flex items-center">
              <input
                type="radio"
                v-model="form.status"
                :value="1"
                class="text-blue-600"
              />
              <span class="ml-2">已发布</span>
            </label>
            <label class="inline-flex items-center">
              <input
                type="radio"
                v-model="form.status"
                :value="0"
                class="text-blue-600"
              />
              <span class="ml-2">草稿</span>
            </label>
          </div>
        </div>

        <UiTextarea
          v-model="form.content"
          label="内容"
          placeholder="请输入公告内容"
          :rows="6"
          :error="errors.content"
        />
      </form>

      <template #footer>
        <div class="flex justify-end gap-3">
          <button
            @click="showDialog = false"
            class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50"
          >
            取消
          </button>
          <button
            @click="handleSubmit"
            :disabled="submitting"
            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50"
          >
            {{ submitting ? "保存中..." : "保存" }}
          </button>
        </div>
      </template>
    </UiModal>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from "vue";
import { PlusIcon } from "@heroicons/vue/24/outline";
import UiTable from "@/shared/components/ui/UiTable.vue";
import UiPagination from "@/shared/components/ui/UiPagination.vue";
import UiBadge from "@/shared/components/ui/UiBadge.vue";
import UiModal from "@/shared/components/ui/UiModal.vue";
import UiInput from "@/shared/components/ui/UiInput.vue";
import UiTextarea from "@/shared/components/ui/UiTextarea.vue";
import { useToast } from "@/shared/composables/useToast";
import { useConfirm } from "@/shared/composables/useConfirm";
import {
  getAdminNotices,
  createAdminNotice,
  updateAdminNotice,
  deleteAdminNotice,
} from "@/shared/api/index";

const { success, error } = useToast();
const { show } = useConfirm();

const notices = ref([]);
const loading = ref(false);
const submitting = ref(false);
const showDialog = ref(false);
const editMode = ref(false);
const errors = reactive({
  title: "",
  content: "",
});

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
});

const form = reactive({
  id: null,
  title: "",
  priority: "normal",
  status: 1,
  content: "",
});

const columns = [
  { prop: "id", label: "ID", width: "80" },
  { prop: "title", label: "标题" },
  { prop: "priority", label: "优先级", width: "100" },
  { prop: "status", label: "状态", width: "100" },
  { prop: "created_at", label: "发布时间", width: "180" },
  { prop: "actions", label: "操作", width: "150" },
];

const validateForm = () => {
  errors.title = "";
  errors.content = "";

  if (!form.title.trim()) {
    errors.title = "请输入公告标题";
    return false;
  }
  if (!form.content.trim()) {
    errors.content = "请输入公告内容";
    return false;
  }
  return true;
};

const loadNotices = async () => {
  loading.value = true;
  try {
    const res = await getAdminNotices({
      type: 1,
      page: pagination.page,
      page_size: pagination.page_size,
    });
    if (res.data.code === 0) {
      notices.value = res.data.data;
      pagination.total = res.data.pagination.total;
    } else {
      error(res.data.message || "加载失败");
    }
  } catch (err) {
    console.error("Failed to load notices:", err);
    error("加载公告失败");
  } finally {
    loading.value = false;
  }
};

const handleAdd = () => {
  editMode.value = false;
  resetForm();
  showDialog.value = true;
};

const handleEdit = (row) => {
  editMode.value = true;
  form.id = row.id;
  form.title = row.title;
  form.priority = row.priority;
  form.status = row.status;
  form.content = row.content;
  showDialog.value = true;
};

const handleDelete = async (row) => {
  try {
    await show("确定要删除该公告吗？", "提示");
    const res = await deleteAdminNotice(row.id);
    if (res.data.code === 0) {
      success("删除成功");
      loadNotices();
    } else {
      error(res.data.message || "删除失败");
    }
  } catch (err) {
    if (err.message !== "canceled") {
      console.error("Failed to delete notice:", err);
      error("删除失败");
    }
  }
};

const handleSubmit = async () => {
  if (!validateForm()) return;

  submitting.value = true;
  try {
    const formData = {
      title: form.title,
      priority: form.priority,
      status: form.status,
      content: form.content,
    };
    let res;
    if (editMode.value) {
      res = await updateAdminNotice(form.id, formData);
    } else {
      res = await createAdminNotice({ ...formData, type: 1 });
    }
    if (res.data.code === 0) {
      success("保存成功");
      showDialog.value = false;
      loadNotices();
    } else {
      error(res.data.message || "保存失败");
    }
  } catch (err) {
    console.error("Failed to submit notice:", err);
    error("保存失败");
  } finally {
    submitting.value = false;
  }
};

const resetForm = () => {
  form.id = null;
  form.title = "";
  form.priority = "normal";
  form.status = 1;
  form.content = "";
  errors.title = "";
  errors.content = "";
};

onMounted(() => {
  loadNotices();
});
</script>