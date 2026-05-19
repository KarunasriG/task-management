$(document).ready(function () {
  let user = JSON.parse(localStorage.getItem("user"));
  const token = localStorage.getItem("token");

  if (!token || !user) {
    window.location.href = "pages/login.html";
    return;
  }

  const permissions = {
    admin: {
      canCreateTask: true,
      canEditAnyTask: true,
      canDeleteAnyTask: true,
      canViewTeam: true,
      canUpdateStatus: true,
    },
    manager: {
      canCreateTask: true,
      canEditOwnTask: true,
      canDeleteOwnTask: true,
      canViewTeam: true,
      canUpdateStatus: true,
    },
    employee: {
      canCreateTask: false,
      canEditAnyTask: false,
      canDeleteAnyTask: false,
      canViewTeam: false,
      canUpdateStatus: true,
    },
  };

  function getPermissions() {
    return permissions[user.active_role] || permissions.employee;
  }

  // --- UI Initialization ---
  function initDashboard() {
    const perms = getPermissions();

    // 1. Update Profile Info
    $("#userName").text(`Hello, ${user.first_name || "User"}`);

    // 2. Setup Role Switcher
    setupRoleSwitcher();

    // 3. Update Header & Sidebar based on Permissions
    updateSidebar(perms);
    updateDashboardHeader(perms);

    // 4. Load Data
    loadTasks();
    if (perms.canViewTeam) {
      loadUsers();
    }
  }

  function setupRoleSwitcher() {
    if (user.roles && user.roles.length > 1) {
      $("#roleSwitcherContainer").removeClass("d-none");
      let roleOptions = "";
      user.roles.forEach((r) => {
        const selected = r === user.active_role ? "selected" : "";
        roleOptions += `<option value="${r}" ${selected}>${r.toUpperCase()}</option>`;
      });
      $("#roleSwitcher").html(roleOptions);
    } else {
      $("#roleSwitcherContainer").addClass("d-none");
      if (!$("#userName").text().includes("(")) {
        $("#userName").append(` (${user.active_role})`);
      }
    }

    // handle secure role switching via via API
    $("#roleSwitcher")
      .off("change")
      .on("change", async function () {
        const newRole = $(this).val();

        Swal.fire({
          title: "Switching Role...",
          text: `Verifying permissions for ${newRole}`,
          allowOutsideClick: false,
          didOpen: () => {
            Swal.showLoading();
          },
        });

        const response = await authAPI.switchRole(newRole);

        if (response.status) {
          // update local state only from backend response
          user = response.data;
          localStorage.setItem("user", JSON.stringify(user));
          localStorage.setItem("token", user.token);

          Swal.fire({
            icon: "success",
            title: "Role Switched",
            text: `You are now acting as ${newRole}`,
            timer: 1500,
            showConfirmButton: false,
          });

          initDashboard();
        } else {
          Swal.fire({
            icon: "error",
            title: "Switch Failed",
            text: response.message,
          });
          // revert dropdown to current active_role
          $("#roleSwitcher").val(user.active_role);
        }
      });
  }

  function updateSidebar(perms) {
    if (perms.canViewTeam) {
      $("#navTeam").removeClass("d-none");
    } else {
      $("#navTeam").addClass("d-none");
    }
  }

  function updateDashboardHeader(perms) {
    const roleTitles = {
      admin: {
        title: "System Administrator",
        subtitle: "Full system oversight and management capabilities.",
      },
      manager: {
        title: "Team Manager",
        subtitle: "Oversee your projects and coordinate with your team.",
      },
      employee: {
        title: "Team Member",
        subtitle: "Track your personal tasks and project contributions.",
      },
    };

    const config = roleTitles[user.active_role] || roleTitles.employee;
    $("#dashboardTitle").text(`Welcome Back, ${user.first_name || "User"}!`);
    $("#dashboardSubtitle").text(config.subtitle);

    if (perms.canCreateTask) {
      $("#createTaskBtn").removeClass("d-none");
    } else {
      $("#createTaskBtn").addClass("d-none");
    }
  }

  // --- task operations ---
  async function loadTasks() {
    $("#taskList").html(
      '<div class="col-12 text-center py-5"><div class="spinner-border text-primary"></div></div>',
    );

    const response = await taskAPI.getTasks();
    if (response.status) {
      renderTasks(response.data);
    } else {
      $("#taskList").html(
        `<div class="col-12 alert alert-danger">${response.message}</div>`,
      );
    }
  }

  function renderTasks(tasks) {
    if (tasks.length === 0) {
      $("#taskList").html(
        '<div class="col-12 text-center py-5"><h3>No tasks found.</h3></div>',
      );
      return;
    }

    const perms = getPermissions();
    let html = "";

    tasks.forEach((task) => {
      const statusBadge = getStatusBadge(task.status);
      const actionButtons = getActionButtons(task, perms);

      html += `
                <div class="col-md-6 col-lg-4">
                    <div class="task-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge-modern ${getPriorityClass(task.priority)}">${task.priority} Priority</span>
                            ${
                              actionButtons.dropdown
                                ? `
                            <div class="dropdown">
                                <button class="btn btn-link text-muted p-0" data-bs-toggle="dropdown">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    ${actionButtons.dropdown}
                                </ul>
                            </div>`
                                : ""
                            }
                        </div>
                        <h5 class="fw-bold mb-2 text-dark">${task.title}</h5>
                        <p class="text-muted small mb-4 flex-grow-1">${task.description || "No description provided."}</p>
                        
                        <div class="d-flex align-items-center mb-3">
                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px;">
                                <i class="fas fa-user text-secondary" style="font-size: 0.8rem;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <p class="mb-0 small fw-semibold text-dark">${task.assignee_name || "Unassigned"}</p>
                                <p class="mb-0 text-muted" style="font-size: 0.7rem;">Assigned to</p>
                            </div>
                            ${statusBadge}
                        </div>

                        <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                            <div class="text-muted" style="font-size: 0.75rem;">
                                <i class="far fa-calendar-alt me-1"></i> ${task.due_date || "No due date"}
                            </div>
                            <div class="d-flex gap-2">
                                ${actionButtons.main}
                            </div>
                        </div>
                    </div>
                </div>
            `;
    });
    $("#taskList").html(html);
  }

  function getActionButtons(task, perms) {
    let mainButtons = "";
    let dropdownButtons = "";

    // 1. status update actions (available based on role)
    if (perms.canUpdateStatus) {
      if (task.status === "Pending") {
        mainButtons += `<button class="btn btn-sm btn-primary-modern update-status" data-id="${task.id}" data-status="In Progress">Start</button>`;
      } else if (task.status === "In Progress") {
        mainButtons += `<button class="btn btn-sm btn-success update-status" data-id="${task.id}" data-status="Completed">Finish</button>`;
      }
    }

    // 2. edit/delete actions (restricted based on permissions and ownership)
    const canEdit =
      perms.canEditAnyTask ||
      (perms.canEditOwnTask && task.created_by == user.user_id);
    const canDelete =
      perms.canDeleteAnyTask ||
      (perms.canDeleteOwnTask &&
        task.created_by == user.user_id &&
        user.active_role === "manager");

    if (canEdit) {
      dropdownButtons += `<li><a class="dropdown-item edit-task" href="#" data-id="${task.id}"><i class="fas fa-edit me-2"></i>Edit</a></li>`;
    }
    if (canDelete) {
      dropdownButtons += `<li><a class="dropdown-item text-danger delete-task" href="#" data-id="${task.id}"><i class="fas fa-trash me-2"></i>Delete</a></li>`;
    }

    return { main: mainButtons, dropdown: dropdownButtons };
  }

  // ---  utility helpers ---
  function getPriorityClass(priority) {
    const classes = {
      High: "bg-danger-subtle text-danger",
      Medium: "bg-warning-subtle text-warning",
      Low: "bg-success-subtle text-success",
    };
    return classes[priority] || "bg-secondary-subtle text-secondary";
  }

  function getStatusBadge(status) {
    const classes = {
      Pending: "bg-secondary-subtle text-secondary",
      "In Progress": "bg-primary-subtle text-primary",
      Completed: "bg-success-subtle text-success",
    };
    return `<span class="badge-modern ${classes[status] || "bg-secondary-subtle text-secondary"}">${status}</span>`;
  }

  async function loadUsers() {
    const response = await authAPI.getUsers();
    if (response.status) {
      let options = '<option value="">Select User (Optional)</option>';
      response.data.forEach((u) => {
        options += `<option value="${u.id}">${u.first_name} ${u.last_name} (${u.role_names})</option>`;
      });
      $("#taskAssignedTo").html(options);
    }
  }

  // --- event handlers ---
  $(document).on("click", ".update-status", async function () {
    const taskId = $(this).data("id");
    const status = $(this).data("status");

    const response = await taskAPI.updateStatus(taskId, status);
    if (response.status) {
      Swal.fire({
        icon: "success",
        title: "Updated",
        text: response.message,
        timer: 1500,
        showConfirmButton: false,
      });
      loadTasks();
    } else {
      Swal.fire({ icon: "error", title: "Error", text: response.message });
    }
  });

  $(document).on("click", ".delete-task", async function () {
    const taskId = $(this).data("id");
    const result = await Swal.fire({
      title: "Are you sure?",
      text: "This action cannot be undone.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#d33",
      confirmButtonText: "Yes, delete it!",
    });

    if (result.isConfirmed) {
      const response = await taskAPI.deleteTask(taskId);
      if (response.status) {
        Swal.fire("Deleted!", response.message, "success");
        loadTasks();
      } else {
        Swal.fire("Error!", response.message, "error");
      }
    }
  });

  $("#taskForm").submit(async function (e) {
    e.preventDefault();
    const taskId = $("#taskId").val();
    const data = {
      title: $("#taskTitle").val(),
      description: $("#taskDesc").val(),
      priority: $("#taskPriority").val(),
      due_date: $("#taskDueDate").val(),
      assigned_to: $("#taskAssignedTo").val() || null,
    };

    const response = taskId
      ? await taskAPI.updateTask(taskId, data)
      : await taskAPI.createTask(data);

    if (response.status) {
      $("#taskModal").modal("hide");
      Swal.fire({
        icon: "success",
        title: "Success",
        text: response.message,
        timer: 1500,
        showConfirmButton: false,
      });
      loadTasks();
      $("#taskForm")[0].reset();
      $("#taskId").val("");
    } else {
      Swal.fire({ icon: "error", title: "Error", text: response.message });
    }
  });

  $(document).on("click", ".edit-task", async function () {
    const taskId = $(this).data("id");
    const response = await taskAPI.getTasks(); // Simplification
    const task = response.data.find((t) => t.id == taskId);

    if (task) {
      $("#modalTitle").text("Edit Task");
      $("#taskId").val(task.id);
      $("#taskTitle").val(task.title);
      $("#taskDesc").val(task.description);
      $("#taskPriority").val(task.priority);
      $("#taskDueDate").val(task.due_date);
      $("#taskAssignedTo").val(task.assigned_to);
      $("#taskModal").modal("show");
    }
  });

  $("#logoutBtn").click(async function () {
    await authAPI.logout();
    localStorage.removeItem("token");
    localStorage.removeItem("user");
    window.location.href = "pages/login.html";
  });

  initDashboard();

  // --- view switching logic ---
  $("#navDashboard").click(function (e) {
    e.preventDefault();
    $(".nav-link").removeClass("active");
    $(this).addClass("active");
    $("#dashboardView").removeClass("d-none");
    $("#teamView").addClass("d-none");
    loadTasks();
  });

  $("#navTeam").click(function (e) {
    e.preventDefault();
    $(".nav-link").removeClass("active");
    $(this).addClass("active");
    $("#dashboardView").addClass("d-none");
    $("#teamView").removeClass("d-none");
    loadUsersView();
  });

  async function loadUsersView() {
    $("#userList").html(
      '<div class="col-12 text-center py-5"><div class="spinner-border text-primary"></div></div>',
    );
    const response = await authAPI.getUsers();
    if (response.status) {
      renderUsers(response.data);
    } else {
      $("#userList").html(
        `<div class="col-12 alert alert-danger">${response.message}</div>`,
      );
    }
  }

  function renderUsers(users) {
    let html = "";
    users.forEach((u) => {
      const roles = u.role_names
        .split(",")
        .map(
          (r) =>
            `<span class="badge-modern bg-primary-subtle text-primary me-1">${r.trim().toUpperCase()}</span>`,
        )
        .join("");

      html += `
        <div class="col-md-6 col-lg-4">
          <div class="task-card">
            <div class="d-flex align-items-center mb-3">
              <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px; font-size: 1.2rem;">
                ${u.first_name.charAt(0)}${u.last_name.charAt(0)}
              </div>
              <div>
                <h5 class="fw-bold mb-0 text-dark">${u.first_name} ${u.last_name}</h5>
                <p class="text-muted small mb-0">User ID: #${u.id}</p>
              </div>
            </div>
            <div class="mb-3">
              <label class="small text-muted d-block mb-1 fw-semibold">ASSIGNED ROLES</label>
              <div class="d-flex flex-wrap gap-1">
                ${roles}
              </div>
            </div>
            <div class="pt-3 border-top mt-auto">
              <button class="btn btn-sm btn-outline-primary w-100 rounded-pill">View Details</button>
            </div>
          </div>
        </div>
      `;
    });
    $("#userList").html(html);
  }
});
