const taskAPI = {
    getTasks: () => apiRequest('tasks', 'GET'),
    createTask: (data) => apiRequest('tasks/create', 'POST', data),
    updateStatus: (taskId, status) => apiRequest('tasks/update-status', 'POST', { task_id: taskId, status: status }),
    updateTask: (taskId, data) => apiRequest('tasks/update', 'POST', { task_id: taskId, ...data }),
    deleteTask: (taskId) => apiRequest('tasks/delete', 'POST', { task_id: taskId })
};
