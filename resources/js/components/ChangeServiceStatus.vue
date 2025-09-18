<template>
  <div>
    <select
      name="status"
      class="form-control"
      v-model="status"
      @change="changeStatus($event)"
      no-close-on-backdrop
      no-close-on-esc
    >
      <option value="Pending">Pending</option>
      <option value="Process">Proses</option>
      <option value="Selesai">Servis Selesai</option>
    </select>
  </div>
</template>

<script>
export default {
  props: ["data"],
  data() {
    return {
      status: "",
    };
  },
  mounted() {
    this.status = this.data.status;
  },
  computed: {
    csrfToken() {
      return document.head.querySelector('meta[name="csrf-token"]').content;
    },
  },
  methods: {
    changeStatus(event) {
      console.log(this.status);
      // Langsung submit form untuk semua status
      event.target.form.submit();
    },
  },
};
</script>